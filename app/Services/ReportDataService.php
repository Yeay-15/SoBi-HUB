<?php

namespace App\Services;

use App\Enums\DocSlot;
use App\Enums\ReportType;
use App\Models\AcademicRecord;
use App\Models\Activity;
use App\Models\FundingDisbursement;
use App\Models\Profile;
use App\Models\Report;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Mengumpulkan data satu laporan menjadi array murni (JSON-safe) - dipakai preview, checklist,
 * narasi, ekspor, dan snapshot beku. Uang selalu string "x.xx" (D-03/D-10).
 */
class ReportDataService
{
    public function build(Profile $profile, Report $report): array
    {
        $start = $report->periodStart();
        $end = $report->periodEnd();
        $startKey = $start->year * 100 + $start->month;
        $endKey = $end->year * 100 + $end->month;

        $rows = ['living' => [], 'ukt' => []];
        $totals = ['living' => 0, 'ukt' => 0];

        $transactions = Transaction::where('profile_id', $profile->id)
            ->whereRaw('(report_year * 100 + report_month) between ? and ?', [$startKey, $endKey])
            ->with(['category', 'attachments', 'items.category'])->orderBy('tx_date')->orderBy('id')->get();

        foreach ($transactions as $t) {
            $pocket = $t->pocket->value;
            if (! isset($rows[$pocket])) {
                continue;
            }
            $rows[$pocket][] = [
                'id' => $t->id,
                'date' => $t->tx_date->toDateString(),
                'category' => $t->category?->name ?? '-',
                'merchant' => $t->merchant,
                'description' => $t->description,
                'amount' => Money::fromCents(Money::toCents($t->amount)),
                'method' => $t->payment_method?->label(),
                'receipt' => $t->receipt_status->label(),
                'receipt_status' => $t->receipt_status->value,
                'files' => $t->attachments->map(fn($a) => ['id' => $a->id, 'name' => $a->original_name])->all(),
                // rincian belanja (opsional); jumlah line_total = amount. Snapshot lama tidak punya kunci ini: baca dengan `?? []`.
                'items' => $t->items->map(fn($i) => [
                    'name' => $i->name,
                    'quantity' => $i->quantity,
                    'unit' => $i->unit,
                    'unit_price' => Money::fromCents(Money::toCents($i->unit_price)),
                    'line_total' => Money::fromCents(Money::toCents($i->line_total)),
                    'category' => $i->category?->name ?? $t->category?->name ?? '-',
                ])->all(),
            ];
            $totals[$pocket] += Money::toCents($t->amount);
        }

        $allocated = DB::table('monthly_allocations as a')
            ->join('funding_disbursements as d', 'd.id', '=', 'a.disbursement_id')
            ->where('d.profile_id', $profile->id)->where('d.pocket', 'living')
            ->whereRaw('(a.year * 100 + a.month) between ? and ?', [$startKey, $endKey])
            ->pluck('a.allocated_amount')->sum(fn($v) => Money::toCents($v));

        $fundingIn = FundingDisbursement::where('profile_id', $profile->id)
            ->whereDate('received_at', '>=', $start->toDateString())
            ->whereDate('received_at', '<=', $end->toDateString())
            ->orderBy('received_at')->get()
            ->map(fn($f) => [
                'date' => $f->received_at->toDateString(),
                'pocket' => $f->pocket->label(),
                'amount' => Money::fromCents(Money::toCents($f->amount)),
                'notes' => $f->notes,
            ])->all();

        $balance = $this->cumulativeBalance($profile, $end->toDateString(), $endKey);

        return [
            'meta' => [
                'type' => $report->report_type->value,
                'type_label' => $report->report_type->label(),
                'period_label' => $report->periodLabel(),
                'year' => $report->year,
                'month' => $report->month,
                'semester_no' => $report->semester_no,
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
            ],
            'identity' => [
                'name' => $profile->name,
                'nim' => $profile->nim,
                'program_study' => $profile->program_study,
                'faculty' => $profile->faculty,
                'university' => $profile->university,
                'cohort_year' => $profile->cohort_year,
                'batch_name' => $profile->batch_name,
                'academic_status' => \App\Enums\AcademicStatus::tryFrom((string) $profile->academic_status)?->label() ?? $profile->academic_status,
            ],
            'finance' => [
                'living' => ['rows' => $rows['living'], 'total' => Money::fromCents($totals['living']), 'allocated' => Money::fromCents($allocated)],
                'ukt' => ['rows' => $rows['ukt'], 'total' => Money::fromCents($totals['ukt'])],
                'funding_in' => $fundingIn,
                'balance_end' => $balance,
            ],
            'activities' => $this->activities($profile, $start->toDateString(), $end->toDateString()),
            'academic' => $this->academic($profile, $report),
        ];
    }

    /** Saldo kumulatif s.d. akhir periode (dana masuk − pengeluaran), per pos. */
    private function cumulativeBalance(Profile $profile, string $endDate, int $endKey): array
    {
        $in = DB::table('funding_disbursements')->where('profile_id', $profile->id)
            ->whereDate('received_at', '<=', $endDate)
            ->selectRaw('pocket, SUM(amount) as total')->groupBy('pocket')->pluck('total', 'pocket');
        $out = DB::table('transactions')->where('profile_id', $profile->id)
            ->whereRaw('(report_year * 100 + report_month) <= ?', [$endKey])
            ->selectRaw('pocket, SUM(amount) as total')->groupBy('pocket')->pluck('total', 'pocket');

        $living = Money::toCents($in['living'] ?? 0) - Money::toCents($out['living'] ?? 0);
        $ukt = Money::toCents($in['ukt'] ?? 0) - Money::toCents($out['ukt'] ?? 0);

        return ['living' => Money::fromCents($living), 'ukt' => Money::fromCents($ukt), 'total' => Money::fromCents($living + $ukt)];
    }

    private function activities(Profile $profile, string $start, string $end): array
    {
        return Activity::where('profile_id', $profile->id)
            ->whereDate('start_date', '<=', $end)
            ->where(function ($q) use ($start) {
                $q->where(fn($w) => $w->whereNull('end_date')->whereDate('start_date', '>=', $start))
                    ->orWhere(fn($w) => $w->whereNotNull('end_date')->whereDate('end_date', '>=', $start));
            })
            ->with('attachments')->orderBy('start_date')->orderBy('id')->get()
            ->map(fn(Activity $a) => [
                'id' => $a->id,
                'type' => $a->type->value,
                'type_label' => $a->type->label(),
                'is_green' => $a->type->isGreen(),
                'title' => $a->title,
                'organizer' => $a->organizer,
                'role' => $a->role?->label(),
                'start' => $a->start_date->toDateString(),
                'end' => $a->end_date?->toDateString(),
                'location' => $a->location,
                'progress' => $a->progress_status->label(),
                'summary' => $a->summary,
                'photos' => $a->attachments
                    ->filter(fn($x) => in_array($x->doc_slot, [DocSlot::Photo, DocSlot::Certificate], true))
                    ->map(fn($x) => [
                        'id' => $x->id,
                        'name' => $x->original_name,
                        'caption' => $x->caption,
                        'sobi' => (bool) $x->has_sobi_attribute,
                        'slot' => $x->doc_slot->value,
                        'mime' => $x->mime_type,
                    ])->values()->all(),
            ])->all();
    }

    /**
     * Semester yang tanggal acuannya (AcademicRecord::periodDate, D-20) jatuh di periode laporan.
     * Bulanan: hanya yang ditandai bulan pergantian. `required`: bulanan ⇒ bila ada; semesteran ⇒ selalu.
     */
    private function academic(Profile $profile, Report $report): array
    {
        $start = $report->periodStart();
        $end = $report->periodEnd();

        $records = $profile->academicRecords()->with('attachments')->orderBy('semester_no')->get()
            ->filter(function (AcademicRecord $r) use ($start, $end, $report) {
                $d = $r->periodDate();
                $inside = $d->between($start, $end);

                return $report->report_type === ReportType::Monthly ? ($inside && $r->is_transition_month) : $inside;
            })->values();

        $required = match ($report->report_type) {
            ReportType::Monthly => $records->isNotEmpty(),
            ReportType::Semester => true,
            ReportType::Annual => false,
        };

        return [
            'required' => $required,
            'records' => $records->map(fn(AcademicRecord $r) => [
                'semester_no' => $r->semester_no,
                'academic_year' => $r->academic_year,
                'status' => $r->status->label(),
                'sks' => $r->sks,
                'ips' => $r->ips,
                'ipk' => $r->ipk,
                'gpa_status' => $r->gpaStatus($profile->gpa_threshold)?->label(),
                'docs' => collect(DocSlot::academicSlots())->map(fn(DocSlot $slot) => [
                    'slot' => $slot->value,
                    'label' => $slot->label(),
                    'files' => $r->attachments->where('doc_slot', $slot)
                        ->map(fn($a) => ['id' => $a->id, 'name' => $a->original_name])->values()->all(),
                ])->all(),
            ])->all(),
        ];
    }
}
