<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Services\BalanceSummaryService;
use App\Services\DashboardChartService;
use App\Services\DashboardProgressService;
use App\Services\ReportDeadlineService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesProfile;

    public function __invoke(Request $request, BalanceSummaryService $balance, ReportDeadlineService $deadline, DashboardChartService $charts, DashboardProgressService $progress): View
    {
        $profile = $this->profile($request);

        $next = $deadline->next($profile);

        return view('dashboard', [
            'profile' => $profile,
            's' => $balance->summary($profile),
            'deadline' => $next,
            'charts' => $charts->charts($profile),
            // Pengingat semester mengikuti bulan laporan yang sedang disiapkan.
            'progress' => $progress->progress($profile, null, Carbon::create($next['year'], $next['month'], 1)),
        ]);
    }
}
