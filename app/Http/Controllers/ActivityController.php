<?php

namespace App\Http\Controllers;

use App\Enums\ActivityRole;
use App\Enums\ActivityType;
use App\Enums\DocSlot;
use App\Enums\ProgressStatus;
use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Http\Requests\ActivityRequest;
use App\Models\Activity;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    use ResolvesProfile;

    public function __construct(private AttachmentService $attachments) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:'.implode(',', array_column(ActivityType::cases(), 'value'))],
            'progress_status' => ['nullable', 'in:'.implode(',', array_column(ProgressStatus::cases(), 'value'))],
        ]);

        $activities = $this->profile($request)->activities()
            ->withCount([
                'attachments',
                'attachments as sobi_count' => fn ($q) => $q->where('has_sobi_attribute', true),
            ])
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['progress_status'] ?? null, fn ($q, $v) => $q->where('progress_status', $v))
            ->orderByDesc('start_date')->orderByDesc('id')->get();

        return view('activities.index', ['activities' => $activities, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('activities.create', $this->formData(null));
    }

    public function store(ActivityRequest $request): RedirectResponse
    {
        $profile = $this->profile($request);

        $this->attachments->inTransaction(function () use ($request, $profile) {
            $activity = $profile->activities()->create($request->payload());
            $this->storeFiles($activity, $profile->id, $request);
        });

        return redirect()->route('activities.index')->with('status', 'Kegiatan tersimpan.');
    }

    public function edit(Request $request, Activity $activity): View
    {
        $this->authorizeOwner($request, $activity);

        return view('activities.edit', $this->formData($activity->load('attachments')));
    }

    public function update(ActivityRequest $request, Activity $activity): RedirectResponse
    {
        $this->authorizeOwner($request, $activity);

        $this->attachments->inTransaction(function () use ($request, $activity) {
            $activity->update($request->payload());
            $this->storeFiles($activity, $activity->profile_id, $request);
        });

        return redirect()->route('activities.edit', $activity)->with('status', 'Kegiatan diperbarui.');
    }

    public function destroy(Request $request, Activity $activity): RedirectResponse
    {
        $this->authorizeOwner($request, $activity);
        $this->attachments->destroyOwner($activity);

        return redirect()->route('activities.index')->with('status', 'Kegiatan dihapus.');
    }

    /** Baris unggahan: files[i], slots[i] (photo|certificate), captions[i], sobi[i] (atribut Sobat Bumi). */
    private function storeFiles(Activity $activity, int $profileId, ActivityRequest $request): void
    {
        foreach ($request->file('files', []) as $i => $file) {
            $this->attachments->storeOne(
                $activity, $profileId, $file,
                DocSlot::tryFrom((string) $request->input("slots.$i", 'photo')) ?? DocSlot::Photo,
                'activities',
                $request->input("captions.$i"),
                $request->boolean("sobi.$i"),
            );
        }
    }

    private function formData(?Activity $activity): array
    {
        return [
            'activity' => $activity,
            'types' => ActivityType::cases(),
            'roles' => ActivityRole::cases(),
            'progress' => ProgressStatus::cases(),
        ];
    }
}
