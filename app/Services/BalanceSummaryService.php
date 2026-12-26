<?php

namespace App\Services;

use App\Enums\ReceiptStatus;
use App\Models\Profile;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rumus mengikuti PRD §3. Semua hitungan memakai sen (integer); hasil dikembalikan sebagai string "x.xx".
 */
class BalanceSummaryService
{
    public const WARNING_RATIO = 0.85;

    public function summary(Profile $profile, ?Carbon $now = null): array
    {
        $now ??= now();

        $in = DB::table('funding_disbursements')->where('profile_id', $profile->id)
            ->selectRaw('pocket, SUM(amount) as total')->groupBy('pocket')->pluck('total', 'pocket');
        $out = DB::table('transactions')->where('profile_id', $profile->id)
            ->selectRaw('pocket, SUM(amount) as total')->groupBy('pocket')->pluck('total', 'pocket');

        $totalIn = $in->sum(fn ($v) => Money::toCents($v));
        $totalOut = $out->sum(fn ($v) => Money::toCents($v));
        $livingRemaining = Money::toCents($in['living'] ?? 0) - Money::toCents($out['living'] ?? 0);
        $uktRemaining = Money::toCents($in['ukt'] ?? 0) - Money::toCents($out['ukt'] ?? 0);

        $month = $this->monthSummary($profile, $now);
        $runway = $this->runway($profile, $livingRemaining);

        $pendingQuery = Transaction::where('profile_id', $profile->id)->where('receipt_status', ReceiptStatus::Pending);

        return [
            'total_in' => Money::fromCents($totalIn),
            'total_out' => Money::fromCents($totalOut),
            'total_remaining' => Money::fromCents($totalIn - $totalOut),
            'living_remaining' => Money::fromCents($livingRemaining),
            'ukt_remaining' => Money::fromCents($uktRemaining),
            'month' => $month,
            'runway_months' => $runway,
            'pending_count' => (clone $pendingQuery)->count(),
            'pending' => (clone $pendingQuery)->with('category')->latest('tx_date')->limit(5)->get(),
        ];
    }

    private function monthSummary(Profile $profile, Carbon $now): array
    {
        $currentKey = $now->year * 12 + $now->month;

        $allocations = DB::table('monthly_allocations as a')
            ->join('funding_disbursements as d', 'd.id', '=', 'a.disbursement_id')
            ->where('d.profile_id', $profile->id)->where('d.pocket', 'living')
            ->get(['a.year', 'a.month', 'a.allocated_amount']);

        $allocatedBy = [];
        foreach ($allocations as $row) {
            $key = $row->year * 12 + $row->month;
            $allocatedBy[$key] = ($allocatedBy[$key] ?? 0) + Money::toCents($row->allocated_amount);
        }

        $realizedBy = [];
        $rows = DB::table('transactions')->where('profile_id', $profile->id)->where('pocket', 'living')
            ->selectRaw('report_year as y, report_month as m, SUM(amount) as total')
            ->groupBy('report_year', 'report_month')->get();
        foreach ($rows as $row) {
            $realizedBy[$row->y * 12 + $row->m] = Money::toCents($row->total);
        }

        $allocated = $allocatedBy[$currentKey] ?? 0;
        $realized = $realizedBy[$currentKey] ?? 0;

        $carry = 0;
        if ($profile->carry_over_enabled) {
            foreach ($allocatedBy as $key => $cents) {
                if ($key < $currentKey) {
                    $carry += $cents - ($realizedBy[$key] ?? 0);
                }
            }
        }

        $ceiling = $allocated + $carry;

        $status = match (true) {
            $allocated === 0 => 'none',
            $realized > $ceiling => 'overbudget',
            $ceiling <= 0 => 'warning',
            $realized / $ceiling >= self::WARNING_RATIO => 'warning',
            default => 'saving',
        };

        return [
            'year' => $now->year,
            'month' => $now->month,
            'label' => $now->copy()->locale('id')->translatedFormat('F Y'),
            'allocated' => Money::fromCents($allocated),
            'carry_over' => Money::fromCents($carry),
            'ceiling' => Money::fromCents($ceiling),
            'realized' => Money::fromCents($realized),
            'remaining' => Money::fromCents($ceiling - $realized),
            'percent' => $ceiling > 0 ? min(100, (int) round($realized / $ceiling * 100)) : ($realized > 0 ? 100 : 0),
            'status' => $status, // none | saving | warning | overbudget
        ];
    }

    /** Sisa Pos Biaya Hidup / rata-rata pengeluaran Biaya Hidup per bulan (bulan yang punya transaksi). */
    private function runway(Profile $profile, int $livingRemainingCents): ?float
    {
        $rows = DB::table('transactions')->where('profile_id', $profile->id)->where('pocket', 'living')
            ->selectRaw('report_year as y, report_month as m, SUM(amount) as total')
            ->groupBy('report_year', 'report_month')->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $average = $rows->sum(fn ($r) => Money::toCents($r->total)) / $rows->count();

        if ($average <= 0) {
            return null;
        }

        return round(max(0, $livingRemainingCents) / $average, 1);
    }
}
