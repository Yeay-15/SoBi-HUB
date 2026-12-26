<?php

namespace App\Services;

use App\Enums\Pocket;
use App\Models\AuditLog;
use App\Models\FundingDisbursement;
use App\Models\MonthlyAllocation;
use App\Support\Money;
use Illuminate\Support\Carbon;

/**
 * Memecah pencairan lump-sum Biaya Hidup menjadi N envelope bulanan (D-02).
 * Panggil di dalam DB::transaction oleh pemanggil.
 */
class FundingAllocationService
{
    /**
     * Sinkronkan envelope dengan kondisi disbursement saat ini (create & update).
     * - Hanya pocket "living" yang punya envelope; pocket lain => semua envelope dihapus.
     * - Baris is_manual_override tetap dipertahankan (selama bulannya masih dalam cakupan);
     *   sisa nominal dibagi rata ke bulan lain, selisih pembulatan di bulan bebas terakhir.
     */
    public function sync(FundingDisbursement $d): void
    {
        if ($d->pocket !== Pocket::Living) {
            $d->allocations()->delete();

            return;
        }

        $months = $this->months($d);
        $inRange = array_map(fn ($m) => $m['year'].'-'.$m['month'], $months);

        $d->allocations()->where('is_manual_override', false)->delete();

        $overrides = $d->allocations()->get()->keyBy(fn ($a) => $a->year.'-'.$a->month);
        foreach ($overrides as $key => $row) {
            if (! in_array($key, $inRange, true)) {
                $row->delete();
                $overrides->forget($key);
            }
        }

        $free = array_values(array_filter($months, fn ($m) => ! $overrides->has($m['year'].'-'.$m['month'])));
        if ($free === []) {
            return;
        }

        $overrideCents = $overrides->sum(fn ($a) => Money::toCents($a->allocated_amount));
        $remaining = max(0, Money::toCents($d->amount) - $overrideCents);

        foreach (Money::split($remaining, count($free)) as $i => $cents) {
            $d->allocations()->create([
                'year' => $free[$i]['year'],
                'month' => $free[$i]['month'],
                'allocated_amount' => Money::fromCents($cents),
                'carry_over_amount' => 0,
                'is_manual_override' => false,
            ]);
        }
    }

    /** Override manual satu bulan. */
    public function override(MonthlyAllocation $allocation, string|float|int $amount): MonthlyAllocation
    {
        $old = (string) $allocation->allocated_amount;

        $allocation->update([
            'allocated_amount' => Money::fromCents(Money::toCents($amount)),
            'is_manual_override' => true,
        ]);

        $this->log('override', $allocation->disbursement, $allocation->label(), $old, (string) $allocation->allocated_amount);

        return $allocation;
    }

    /** Kembalikan satu bulan ke otomatis, lalu hitung ulang pembagian. */
    public function reset(MonthlyAllocation $allocation): void
    {
        $disbursement = $allocation->disbursement;
        [$year, $month, $old] = [$allocation->year, $allocation->month, (string) $allocation->allocated_amount];

        $allocation->update(['is_manual_override' => false]);
        $this->sync($disbursement);

        // sync() membuat ulang baris non-override, jadi nominal baru dibaca ulang lewat bulannya.
        $new = $disbursement->allocations()->where('year', $year)->where('month', $month)->value('allocated_amount');
        $this->log('reset', $disbursement, $allocation->label(), $old, $new !== null ? (string) $new : null);
    }

    /** Catat override/reset sebagai satu entri pada pencairan induknya (nominal lama → baru). */
    private function log(string $event, FundingDisbursement $d, string $monthLabel, ?string $old, ?string $new): void
    {
        AuditLog::record($event, $d, 'Alokasi '.$monthLabel.' - '.$d->auditLabel(), ['allocated_amount' => ['old' => $old, 'new' => $new]]);
    }

    /** Selisih (sen) antara nominal pencairan dan total envelope. 0 = seimbang. */
    public function difference(FundingDisbursement $d): int
    {
        return Money::toCents($d->amount) - $d->allocations()->get()->sum(fn ($a) => Money::toCents($a->allocated_amount));
    }

    /** @return array<int, array{year:int, month:int}> */
    public function months(FundingDisbursement $d): array
    {
        // Bulan mulai dipilih eksplisit (mis. Juli 2026 untuk periode Jul-Des); data lama tanpa
        // pilihan tetap mulai dari bulan tanggal terima.
        $start = $d->coverage_start_month && $d->period_year
            ? Carbon::create((int) $d->period_year, (int) $d->coverage_start_month, 1)->startOfMonth()
            : Carbon::parse($d->received_at)->startOfMonth();
        $result = [];

        for ($i = 0; $i < max(1, (int) $d->coverage_months); $i++) {
            $m = $start->copy()->addMonthsNoOverflow($i);
            $result[] = ['year' => $m->year, 'month' => $m->month];
        }

        return $result;
    }
}
