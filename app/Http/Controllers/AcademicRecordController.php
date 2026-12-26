<?php

namespace App\Http\Controllers;

use App\Enums\AcademicStatus;
use App\Enums\DocSlot;
use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Http\Requests\AcademicRecordRequest;
use App\Models\AcademicRecord;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicRecordController extends Controller
{
    use ResolvesProfile;

    public function __construct(private AttachmentService $attachments) {}

    public function index(Request $request): View
    {
        $profile = $this->profile($request);
        $records = $profile->academicRecords()->with('attachments')->orderByDesc('semester_no')->get();

        return view('academic.index', [
            'profile' => $profile,
            'records' => $records,
            'latest' => $records->firstWhere(fn ($r) => $r->ipk !== null),
        ]);
    }

    public function create(): View
    {
        return view('academic.create', $this->formData(null));
    }

    public function store(AcademicRecordRequest $request): RedirectResponse
    {
        $profile = $this->profile($request);

        $this->attachments->inTransaction(function () use ($request, $profile) {
            $record = $profile->academicRecords()->create($request->payload());
            $this->storeDocs($record, $profile->id, $request);
        });

        return redirect()->route('academic.index')->with('status', 'Data akademik tersimpan.');
    }

    public function edit(Request $request, AcademicRecord $record): View
    {
        $this->authorizeOwner($request, $record);

        return view('academic.edit', $this->formData($record->load('attachments')));
    }

    public function update(AcademicRecordRequest $request, AcademicRecord $record): RedirectResponse
    {
        $this->authorizeOwner($request, $record);

        $this->attachments->inTransaction(function () use ($request, $record) {
            $record->update($request->payload());
            $this->storeDocs($record, $record->profile_id, $request);
        });

        return redirect()->route('academic.index')->with('status', 'Data akademik diperbarui.');
    }

    public function destroy(Request $request, AcademicRecord $record): RedirectResponse
    {
        $this->authorizeOwner($request, $record);
        $this->attachments->destroyOwner($record);

        return redirect()->route('academic.index')->with('status', 'Data akademik dihapus.');
    }

    private function storeDocs(AcademicRecord $record, int $profileId, AcademicRecordRequest $request): void
    {
        foreach (DocSlot::academicSlots() as $slot) {
            $this->attachments->store($record, $profileId, $request->file("docs.{$slot->value}", []), $slot, 'academic');
        }
    }

    private function formData(?AcademicRecord $record): array
    {
        return [
            'record' => $record,
            'statuses' => AcademicStatus::cases(),
            'slots' => DocSlot::academicSlots(),
        ];
    }
}
