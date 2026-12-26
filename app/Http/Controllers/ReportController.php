<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Models\AuditLog;
use App\Models\Report;
use App\Services\ReadinessChecklistService;
use App\Services\ReportDataService;
use App\Services\ReportExportService;
use App\Services\ReportNarrativeService;
use App\Services\ReportPdfService;
use App\Services\ReportXlsxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    use ResolvesProfile;

    public function __construct(
        private ReportDataService $data,
        private ReadinessChecklistService $checklist,
        private ReportNarrativeService $narrative,
        private ReportExportService $export,
        private ReportPdfService $pdf,
        private ReportXlsxService $xlsx,
    ) {}

    public function index(Request $request): View
    {
        $profile = $this->profile($request);

        return view('reports.index', [
            'profile' => $profile,
            'reports' => $profile->reports()->orderByDesc('year')->orderByDesc('month')->orderByDesc('semester_no')->orderByDesc('id')->get(),
            'types' => ReportType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);

        $v = $request->validate([
            'report_type' => ['required', Rule::enum(ReportType::class)],
            'year' => ['required', 'integer', 'between:2020,2100'],
            'month' => ['nullable', 'required_if:report_type,monthly', 'integer', 'between:1,12'],
            'semester_no' => ['nullable', 'required_if:report_type,semester', 'integer', 'in:1,2'],
        ]);

        $type = ReportType::from($v['report_type']);
        $report = Report::firstOrCreate([
            'profile_id' => $profile->id,
            'report_type' => $type,
            'year' => (int) $v['year'],
            'month' => $type === ReportType::Monthly ? (int) $v['month'] : null,
            'semester_no' => $type === ReportType::Semester ? (int) $v['semester_no'] : null,
        ]);

        return redirect()->route('reports.show', $report);
    }

    public function show(Request $request, Report $report): View
    {
        $this->authorizeOwner($request, $report);
        $profile = $this->profile($request);

        if ($report->isLocked() && $report->snapshot_json) {
            $data = $report->snapshot_json['data'];
            $sections = $report->snapshot_json['narrative'];
            $check = null;
        } else {
            $data = $this->data->build($profile, $report);
            $sections = $this->narrative->sections($report, $data);
            $check = $this->checklist->check($profile, $data);
        }

        return view('reports.show', [
            'report' => $report,
            'd' => $data,
            'sections' => $sections,
            'check' => $check,
            'labels' => ReportNarrativeService::SECTIONS,
            'copyText' => $this->export->copyText($data, $sections),
            'zipAvailable' => $this->export->zipAvailable(),
            'pdfAvailable' => $this->pdf->available(),
            'pdfMergeAvailable' => $this->pdf->mergeAvailable(),
            'xlsxAvailable' => $this->xlsx->available(),
        ]);
    }

    /** Simpan suntingan narasi - hanya untuk laporan ini, data sumber tidak berubah. */
    public function update(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeOwner($request, $report);
        abort_if($report->isLocked(), 403, 'Laporan sudah dibekukan.');

        $rules = collect(array_keys(ReportNarrativeService::SECTIONS))->mapWithKeys(fn($k) => ["narrative.$k" => ['nullable', 'string', 'max:5000']])->all();
        $v = $request->validate($rules);

        $report->update(['narrative_json' => collect($v['narrative'] ?? [])->map(fn($t) => (string) $t)->all()]);

        return back()->with('status', 'Narasi disimpan.');
    }

    public function resetNarrative(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeOwner($request, $report);
        abort_if($report->isLocked(), 403, 'Laporan sudah dibekukan.');

        $report->update(['narrative_json' => null]);

        return back()->with('status', 'Narasi dikembalikan ke draf otomatis.');
    }

    /** Alur: draft → ready → submitted (snapshot beku); ready → draft diperbolehkan, submitted terkunci. */
    public function status(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeOwner($request, $report);
        $profile = $this->profile($request);

        $v = $request->validate([
            'to' => ['required', Rule::enum(ReportStatus::class)],
            'submission_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $to = ReportStatus::from($v['to']);
        $from = $report->status;

        $allowed = match ($from) {
            ReportStatus::Draft => [ReportStatus::Ready],
            ReportStatus::Ready => [ReportStatus::Draft, ReportStatus::Submitted],
            ReportStatus::Submitted => [],
        };
        if (! in_array($to, $allowed, true)) {
            return back()->withErrors(['status' => "Status tidak dapat diubah dari {$from->label()} ke {$to->label()}."]);
        }

        if ($to === ReportStatus::Draft) {
            $report->update(['status' => $to]);

            return back()->with('status', 'Laporan dikembalikan ke Draft.');
        }

        $data = $this->data->build($profile, $report);
        $check = $this->checklist->check($profile, $data);
        if (! $check['can_ready']) {
            return back()->withErrors(['status' => 'Checklist kesiapan belum lolos - perbaiki item berikon merah terlebih dahulu.']);
        }

        if ($to === ReportStatus::Ready) {
            $report->update(['status' => $to]);

            return back()->with('status', 'Laporan ditandai Siap Submit.');
        }

        $report->update([
            'status' => ReportStatus::Submitted,
            'submitted_at' => now(),
            'submission_notes' => $v['submission_notes'] ?? null,
            'snapshot_json' => [
                'taken_at' => now()->toIso8601String(),
                'data' => $data,
                'narrative' => $this->narrative->sections($report, $data),
            ],
        ]);

        return back()->with('status', 'Laporan ditandai Sudah Dilaporkan dan datanya dibekukan.');
    }

    public function zip(Request $request, Report $report): BinaryFileResponse|RedirectResponse
    {
        $this->authorizeOwner($request, $report);

        if (! $this->export->zipAvailable()) {
            return back()->withErrors(['zip' => 'Ekstensi PHP zip belum terpasang di container (tambahkan ext-zip ke image).']);
        }

        if ($report->isLocked() && $report->snapshot_json) {
            $data = $report->snapshot_json['data'];
            $sections = $report->snapshot_json['narrative'];
        } else {
            $data = $this->data->build($this->profile($request), $report);
            $sections = $this->narrative->sections($report, $data);
        }

        $path = $this->export->zip($report, $data, $sections);
        $this->logExport($request, $report, 'ZIP');
        $name = 'SoBiHub_' . $report->report_type->value . '_' . $report->year . ($report->month ? sprintf('-%02d', $report->month) : '') . ($report->semester_no ? '-S' . $report->semester_no : '') . '.zip';

        return response()->download($path, $name)->deleteFileAfterSend(true);
    }

    /** Sumber data ekspor: snapshot bila terkunci, selain itu data langsung. @return array{0: array, 1: array} */
    private function exportData(Request $request, Report $report): array
    {
        if ($report->isLocked() && $report->snapshot_json) {
            return [$report->snapshot_json['data'], $report->snapshot_json['narrative']];
        }
        $data = $this->data->build($this->profile($request), $report);

        return [$data, $this->narrative->sections($report, $data)];
    }

    /** Catat unduhan ekspor (hanya setelah file berhasil dibuat; isi laporan tidak disalin ke log). */
    private function logExport(Request $request, Report $report, string $format, array $extra = []): void
    {
        AuditLog::record('export', $report, $report->title(), ['Format' => $format] + $extra, $this->profile($request)->id);
    }

    private function fileName(Report $report, string $ext): string
    {
        return 'SoBiHub_' . $report->report_type->value . '_' . $report->year . ($report->month ? sprintf('-%02d', $report->month) : '') . ($report->semester_no ? '-S' . $report->semester_no : '') . '.' . $ext;
    }

    public function pdf(Request $request, Report $report): Response|RedirectResponse
    {
        $this->authorizeOwner($request, $report);

        if (! $this->pdf->available()) {
            return back()->withErrors(['pdf' => 'Paket PDF belum terpasang: composer require barryvdh/laravel-dompdf setasign/fpdi']);
        }

        [$data, $sections] = $this->exportData($request, $report);
        $binary = $this->pdf->render($report, $data, $sections, $request->boolean('attachments'));
        $this->logExport($request, $report, 'PDF', ['Dengan lampiran' => $request->boolean('attachments') ? 'ya' : 'tidak']);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $this->fileName($report, 'pdf') . '"',
        ]);
    }

    public function xlsx(Request $request, Report $report): BinaryFileResponse|RedirectResponse
    {
        $this->authorizeOwner($request, $report);

        if (! $this->xlsx->available()) {
            return back()->withErrors(['xlsx' => 'Paket Excel belum terpasang: composer require phpoffice/phpspreadsheet']);
        }

        [$data] = $this->exportData($request, $report);
        $file = $this->xlsx->build($data);
        $this->logExport($request, $report, 'Excel');

        return response()->download($file, $this->fileName($report, 'xlsx'))->deleteFileAfterSend(true);
    }

    public function destroy(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeOwner($request, $report);
        abort_if($report->isLocked(), 403, 'Laporan yang sudah dilaporkan tidak dapat dihapus.');

        $report->delete();

        return redirect()->route('reports.index')->with('status', 'Draf laporan dihapus.');
    }
}
