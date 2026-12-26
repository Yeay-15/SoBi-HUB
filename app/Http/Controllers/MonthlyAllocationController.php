<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonthlyAllocationRequest;
use App\Models\MonthlyAllocation;
use App\Services\FundingAllocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonthlyAllocationController extends Controller
{
    public function __construct(private FundingAllocationService $allocation) {}

    public function update(MonthlyAllocationRequest $request, MonthlyAllocation $allocation): RedirectResponse|JsonResponse
    {
        $this->authorizeAllocation($request, $allocation);

        DB::transaction(fn () => $this->allocation->override($allocation, $request->validated('allocated_amount')));

        $message = "Alokasi {$allocation->label()} diubah manual.";

        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('status', $message);
    }

    public function reset(Request $request, MonthlyAllocation $allocation): RedirectResponse|JsonResponse
    {
        $this->authorizeAllocation($request, $allocation);

        DB::transaction(fn () => $this->allocation->reset($allocation));

        $message = 'Override dibatalkan, alokasi dihitung ulang otomatis.';

        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('status', $message);
    }

    private function authorizeAllocation(Request $request, MonthlyAllocation $allocation): void
    {
        $profile = \App\Models\Profile::where('user_id', $request->user()->id)->first();
        abort_unless($profile && (int) $allocation->disbursement->profile_id === $profile->id, 404);
    }
}
