<?php

namespace App\Http\Controllers;

use App\Enums\DocSlot;
use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Http\Requests\FundingDisbursementRequest;
use App\Models\FundingDisbursement;
use App\Services\AttachmentService;
use App\Services\FundingAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FundingDisbursementController extends Controller
{
    use ResolvesProfile;

    public function __construct(
        private FundingAllocationService $allocation,
        private AttachmentService $attachments,
    ) {}

    public function index(Request $request): View
    {
        $disbursements = $this->profile($request)->disbursements()
            ->withCount('attachments')->latest('received_at')->latest('id')->get();

        return view('funding.index', compact('disbursements'));
    }

    public function create(): View
    {
        return view('funding.create', ['disbursement' => null]);
    }

    public function store(FundingDisbursementRequest $request): RedirectResponse
    {
        $profile = $this->profile($request);

        $disbursement = $this->attachments->inTransaction(function () use ($request, $profile) {
            $d = $profile->disbursements()->create($request->payload());
            $this->allocation->sync($d);
            $this->attachments->store($d, $profile->id, $request->file('proofs', []), DocSlot::FundingProof, 'funding');

            return $d;
        });

        return redirect()->route('funding.show', $disbursement)->with('status', 'Dana masuk tersimpan.');
    }

    public function show(Request $request, FundingDisbursement $disbursement): View
    {
        $this->authorizeOwner($request, $disbursement);

        return view('funding.show', [
            'disbursement' => $disbursement->load([
                'allocations' => fn ($q) => $q->orderBy('year')->orderBy('month'),
                'attachments',
            ]),
            'difference' => $this->allocation->difference($disbursement),
        ]);
    }

    public function edit(Request $request, FundingDisbursement $disbursement): View
    {
        $this->authorizeOwner($request, $disbursement);

        return view('funding.edit', ['disbursement' => $disbursement->load('attachments')]);
    }

    public function update(FundingDisbursementRequest $request, FundingDisbursement $disbursement): RedirectResponse
    {
        $this->authorizeOwner($request, $disbursement);

        $this->attachments->inTransaction(function () use ($request, $disbursement) {
            $disbursement->update($request->payload());
            $this->allocation->sync($disbursement->refresh());
            $this->attachments->store(
                $disbursement, $disbursement->profile_id, $request->file('proofs', []), DocSlot::FundingProof, 'funding'
            );
        });

        return redirect()->route('funding.show', $disbursement)->with('status', 'Dana masuk diperbarui.');
    }

    public function destroy(Request $request, FundingDisbursement $disbursement): RedirectResponse
    {
        $this->authorizeOwner($request, $disbursement);

        $paths = $disbursement->attachments()->pluck('file_path')->all();
        DB::transaction(function () use ($disbursement) {
            $disbursement->attachments()->delete();
            $disbursement->delete(); // monthly_allocations ikut terhapus (cascade)
        });
        Storage::disk(AttachmentService::DISK)->delete($paths);

        return redirect()->route('funding.index')->with('status', 'Dana masuk dihapus.');
    }
}
