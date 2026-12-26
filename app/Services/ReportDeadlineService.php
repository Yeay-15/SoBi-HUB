<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Profile;
use App\Models\Report;
use Illuminate\Support\Carbon;

/** Hitung mundur laporan bulanan: laporan bulan lalu jatuh tempo pada `report_due_day` bulan berjalan. */
class ReportDeadlineService
{
    public function next(Profile $profile, ?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy()->startOfDay();
        $dueDay = min(max((int) $profile->report_due_day, 1), 28);

        $target = $now->copy()->startOfMonth()->subMonth();
        $due = $now->copy()->startOfMonth()->day($dueDay);

        if ($this->submitted($profile, $target)) {
            $target = $now->copy()->startOfMonth();
            $due = $due->copy()->addMonth();
        }

        $report = Report::where('profile_id', $profile->id)->where('report_type', ReportType::Monthly)
            ->where('year', $target->year)->where('month', $target->month)->first();

        $days = (int) round($now->diffInDays($due, false));

        return [
            'year' => $target->year, 'month' => $target->month,
            'label' => $target->copy()->locale('id')->translatedFormat('F Y'),
            'due' => $due, 'days' => $days, 'overdue' => $days < 0, 'report' => $report,
        ];
    }

    private function submitted(Profile $profile, Carbon $month): bool
    {
        return Report::where('profile_id', $profile->id)->where('report_type', ReportType::Monthly)
            ->where('year', $month->year)->where('month', $month->month)
            ->where('status', ReportStatus::Submitted)->exists();
    }
}
