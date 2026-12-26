<?php

namespace App\Services;

use App\Models\Profile;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data grafik dashboard (Fase 3b-2b). Semua hitungan dalam sen (D-10); tinggi batang sudah
 * dihitung di sini sebagai persen integer sehingga view tidak berisi aritmetika.
 */
class DashboardChartService
{
    public const MONTHS = 6;

    /**
     * @return array{trend: array<int, array<string, mixed>>, trend_empty: bool, categories: array<int, array<string, mixed>>, categories_total: string, month_label: string}
     */
    public function charts(Profile $profile, ?Carbon $now = null): array
    {
        $now ??= now();

        $trend = $this->trend($profile, $now);
        [$categories, $total] = $this->categories($profile, $now);

        return [
            'trend' => $trend,
            'trend_empty' => collect($trend)->every(fn ($t) => $t['allocated'] === '0.00' && $t['realized'] === '0.00'),
            'categories' => $categories,
            'categories_total' => Money::fromCents($total),
            'month_label' => $now->copy()->startOfMonth()->locale('id')->translatedFormat('F Y'),
            'pace' => $this->pace($profile, $now),
            'gpa' => $this->gpa($profile),
        ];
    }

    /** Plafon (alokasi) vs realisasi pos Biaya Hidup per bulan, MONTHS bulan terakhir sampai bulan berjalan. */
    private function trend(Profile $profile, Carbon $now): array
    {
        $allocatedBy = [];
        $rows = DB::table('monthly_allocations as a')
            ->join('funding_disbursements as d', 'd.id', '=', 'a.disbursement_id')
            ->where('d.profile_id', $profile->id)->where('d.pocket', 'living')
            ->get(['a.year', 'a.month', 'a.allocated_amount']);
        foreach ($rows as $row) {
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

        $points = [];
        for ($i = self::MONTHS - 1; $i >= 0; $i--) {
            $d = $now->copy()->startOfMonth()->subMonths($i);
            $key = $d->year * 12 + $d->month;
            $points[] = [
                'label' => $d->copy()->locale('id')->translatedFormat('M'),
                'full_label' => $d->copy()->locale('id')->translatedFormat('F Y'),
                'allocated_c' => $allocatedBy[$key] ?? 0,
                'realized_c' => $realizedBy[$key] ?? 0,
            ];
        }

        $max = max(1, ...array_map(fn ($p) => max($p['allocated_c'], $p['realized_c']), $points));

        return array_map(function ($p) use ($max) {
            $a = $p['allocated_c'];
            $r = $p['realized_c'];

            $status = match (true) {
                $a === 0 => $r > 0 ? 'overbudget' : 'none',
                $r > $a => 'overbudget',
                $r / $a >= BalanceSummaryService::WARNING_RATIO => 'warning',
                default => 'saving',
            };

            return [
                'label' => $p['label'],
                'full_label' => $p['full_label'],
                'allocated' => Money::fromCents($a),
                'realized' => Money::fromCents($r),
                'allocated_h' => $this->height($a, $max),
                'realized_h' => $this->height($r, $max),
                'status' => $status, // none | saving | warning | overbudget
            ];
        }, $points);
    }

    /**
     * Pengeluaran bulan berjalan (semua pos) per kategori, terbesar dulu.
     * Transaksi yang punya rincian dihitung per item (kategori item, atau kategori transaksi bila item tidak
     * memilih); transaksi tanpa rincian dihitung utuh seperti biasa. Jumlah keduanya tetap sama dengan total.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    private function categories(Profile $profile, Carbon $now): array
    {
        $period = fn ($q) => $q->where('t.profile_id', $profile->id)
            ->where('t.report_year', $now->year)->where('t.report_month', $now->month);

        $plain = $period(DB::table('transactions as t'))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('transaction_items as i')->whereColumn('i.transaction_id', 't.id'))
            ->selectRaw('t.category_id as cid, SUM(t.amount) as total')
            ->groupBy('t.category_id')->get();

        $split = $period(DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id'))
            ->selectRaw('COALESCE(i.category_id, t.category_id) as cid, SUM(i.line_total) as total')
            ->groupBy(DB::raw('COALESCE(i.category_id, t.category_id)'))->get();

        $names = DB::table('expense_categories')->pluck('name', 'id');
        $byCategory = [];
        foreach ($plain->concat($split) as $row) {
            $byCategory[$row->cid] = ($byCategory[$row->cid] ?? 0) + Money::toCents($row->total);
        }

        $items = collect($byCategory)
            ->map(fn ($cents, $cid) => ['name' => $names[$cid] ?? '-', 'cents' => $cents])
            ->filter(fn ($r) => $r['cents'] > 0)
            ->sortByDesc('cents')->values();

        $total = (int) $items->sum('cents');

        return [
            $items->map(fn ($r) => [
                'name' => $r['name'],
                'amount' => Money::fromCents($r['cents']),
                'percent' => (int) round($r['cents'] / $total * 100),
            ])->all(),
            $total,
        ];
    }

    /**
     * Laju pengeluaran Biaya Hidup bulan berjalan: kumulatif per hari vs garis laju ideal (plafon dibagi rata).
     * Koordinat sudah dalam skala 0..100 (x = hari, y = 100 berarti dasar grafik) agar view hanya menggambar.
     *
     * @return array<string, mixed>
     */
    private function pace(Profile $profile, Carbon $now): array
    {
        $days = $now->daysInMonth;

        $ceiling = 0;
        $rows = DB::table('monthly_allocations as a')
            ->join('funding_disbursements as d', 'd.id', '=', 'a.disbursement_id')
            ->where('d.profile_id', $profile->id)->where('d.pocket', 'living')
            ->where('a.year', $now->year)->where('a.month', $now->month)
            ->get(['a.allocated_amount']);
        foreach ($rows as $row) {
            $ceiling += Money::toCents($row->allocated_amount);
        }

        $perDay = array_fill(1, $days, 0);
        $txs = DB::table('transactions')->where('profile_id', $profile->id)->where('pocket', 'living')
            ->where('report_year', $now->year)->where('report_month', $now->month)
            ->get(['tx_date', 'amount']);
        foreach ($txs as $tx) {
            $day = min($days, max(1, Carbon::parse($tx->tx_date)->day));
            $perDay[$day] += Money::toCents($tx->amount);
        }

        $today = $now->day;
        $running = 0;
        $cumulative = [];
        for ($d = 1; $d <= $today; $d++) {
            $running += $perDay[$d];
            $cumulative[$d] = $running;
        }

        $spent = $running;
        $scaleMax = max(1, $ceiling, $spent);
        $x = fn (int $d) => $days > 1 ? round(($d - 1) / ($days - 1) * 100, 2) : 0;
        $y = fn (int $c) => round(100 - $c / $scaleMax * 100, 2);

        $points = [];
        foreach ($cumulative as $d => $c) {
            $points[] = $x($d).','.$y($c);
        }

        $projected = $today > 0 ? (int) round($spent / $today * $days) : 0;

        return [
            'has_data' => $ceiling > 0 || $spent > 0,
            'days' => $days,
            'today' => $today,
            'spent' => Money::fromCents($spent),
            'ceiling' => Money::fromCents($ceiling),
            'projected' => Money::fromCents($projected),
            'points' => implode(' ', $points),
            'last_x' => $x($today),
            'last_y' => $y($spent),
            'ceiling_y' => $ceiling > 0 ? $y($ceiling) : null,
            'pace_end_y' => $ceiling > 0 ? $y($ceiling) : null, // garis laju ideal: (0,100) → (100, ceiling_y)
            'status' => match (true) {
                $ceiling === 0 => 'none',
                $spent > $ceiling => 'overbudget',
                $projected > $ceiling => 'warning',
                default => 'saving',
            },
        ];
    }

    /**
     * Tren IPS/IPK per semester dan ambang minimal beasiswa. Skala 0..4 → y 0..100 (100 = dasar grafik).
     *
     * @return array<string, mixed>
     */
    private function gpa(Profile $profile): array
    {
        $records = DB::table('academic_records')->where('profile_id', $profile->id)
            ->orderBy('semester_no')->get(['semester_no', 'ips', 'ipk']);

        $y = fn ($v) => round(100 - min(4.0, max(0.0, (float) $v)) / 4 * 100, 2);
        $n = $records->count();
        $x = fn (int $i) => $n > 1 ? round($i / ($n - 1) * 100, 2) : 50;

        $ipk = [];
        $ips = [];
        $labels = [];
        foreach ($records->values() as $i => $r) {
            $labels[] = ['x' => $x($i), 'label' => 'S'.$r->semester_no];
            if ($r->ipk !== null) {
                $ipk[] = ['x' => $x($i), 'y' => $y($r->ipk), 'value' => number_format((float) $r->ipk, 2)];
            }
            if ($r->ips !== null) {
                $ips[] = ['x' => $x($i), 'y' => $y($r->ips), 'value' => number_format((float) $r->ips, 2)];
            }
        }

        $pts = fn (array $a) => implode(' ', array_map(fn ($p) => $p['x'].','.$p['y'], $a));

        return [
            'has_data' => $ipk !== [] || $ips !== [],
            'labels' => $labels,
            'ipk' => $ipk, 'ipk_line' => $pts($ipk),
            'ips' => $ips, 'ips_line' => $pts($ips),
            'threshold' => number_format((float) $profile->gpa_threshold, 2),
            'threshold_y' => $y($profile->gpa_threshold),
        ];
    }

    /** Persen tinggi batang; nilai > 0 selalu terlihat (minimal 3%). */
    private function height(int $cents, int $max): int
    {
        if ($cents <= 0) {
            return 0;
        }

        return max(3, (int) round($cents / $max * 100));
    }
}
