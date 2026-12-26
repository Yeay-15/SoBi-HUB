<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Report;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * PDF laporan (barryvdh/laravel-dompdf). Lampiran gambar disisipkan sebagai halaman; lampiran PDF
 * digabung dengan setasign/fpdi bila terpasang (parser gratis FPDI tidak mendukung PDF terkompresi
 * modern - file yang gagal dilewati dan dicatat di halaman akhir).
 */
class ReportPdfService
{
    private const MAX_EDGE = 900;

    public function available(): bool
    {
        return class_exists(\Barryvdh\DomPDF\Facade\Pdf::class);
    }

    /** FPDI tidak membawa FPDF sendiri (composer require setasign/fpdf); memuat Fpdi tanpa FPDF melempar Error. */
    public function mergeAvailable(): bool
    {
        try {
            return class_exists(\FPDF::class) && class_exists(\setasign\Fpdi\Fpdi::class);
        } catch (\Throwable) {
            return false;
        }
    }

    public function render(Report $report, array $data, array $sections, bool $withAttachments): string
    {
        $att = $this->attachments($report, $data);

        $photos = [];
        foreach ($data['activities'] as $a) {
            foreach ($a['photos'] as $p) {
                if (isset($att[$p['id']]) && $att[$p['id']]->isImage() && ($uri = $this->dataUri($att[$p['id']]))) {
                    $photos[$p['id']] = $uri;
                }
            }
        }

        $appendix = [];   // gambar: tampil sebagai halaman lampiran
        $pdfFiles = [];   // PDF: digabung lewat FPDI
        if ($withAttachments) {
            foreach ($this->appendixItems($data) as [$label, $id]) {
                $a = $att[$id] ?? null;
                if (! $a) {
                    continue;
                }
                if ($a->isImage() && ($uri = $this->dataUri($a))) {
                    $appendix[] = ['label' => $label, 'uri' => $uri];
                } elseif ($a->isPdf() && Storage::disk(AttachmentService::DISK)->exists($a->file_path)) {
                    $pdfFiles[] = ['label' => $label, 'path' => Storage::disk(AttachmentService::DISK)->path($a->file_path)];
                }
            }
        }

        $binary = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf', [
            'd' => $data, 'sections' => $sections, 'labels' => ReportNarrativeService::SECTIONS,
            'photos' => $photos, 'appendix' => $appendix, 'title' => $report->title(),
        ])->setPaper('a4', 'portrait')->output();

        return ($pdfFiles === [] || ! $this->mergeAvailable()) ? $binary : $this->merge($binary, $pdfFiles);
    }

    /** @return array<int, array{0: string, 1: int}> [label, attachment id] */
    private function appendixItems(array $data): array
    {
        $items = [];
        foreach (['living' => 'Struk Biaya Hidup', 'ukt' => 'Bukti UKT/SPP'] as $pocket => $name) {
            foreach ($data['finance'][$pocket]['rows'] as $r) {
                foreach ($r['files'] as $f) {
                    $items[] = [$name.' '.$r['date'].' - '.$r['description'], $f['id']];
                }
            }
        }
        foreach ($data['academic']['records'] as $r) {
            foreach ($r['docs'] as $doc) {
                foreach ($doc['files'] as $f) {
                    $items[] = [$doc['label'].' semester '.$r['semester_no'], $f['id']];
                }
            }
        }

        return $items;
    }

    /** @return \Illuminate\Support\Collection<int, Attachment> */
    private function attachments(Report $report, array $data)
    {
        $ids = [];
        foreach ($data['activities'] as $a) {
            foreach ($a['photos'] as $p) {
                $ids[] = $p['id'];
            }
        }
        foreach ($this->appendixItems($data) as [, $id]) {
            $ids[] = $id;
        }

        return Attachment::whereIn('id', array_unique($ids))->where('profile_id', $report->profile_id)->get()->keyBy('id');
    }

    /** Perkecil ke ≤900 px (bila GD ada) agar PDF tidak membengkak; mengembalikan null bila file hilang/terlalu besar. */
    private function dataUri(Attachment $a): ?string
    {
        $disk = Storage::disk(AttachmentService::DISK);
        if (! $disk->exists($a->file_path)) {
            return null;
        }
        $raw = $disk->get($a->file_path);

        if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($raw))) {
            [$w, $h] = [imagesx($img), imagesy($img)];
            if (max($w, $h) > self::MAX_EDGE) {
                $scaled = $w >= $h ? imagescale($img, self::MAX_EDGE) : imagescale($img, (int) round($w * self::MAX_EDGE / $h), self::MAX_EDGE);
                if ($scaled) {
                    $img = $scaled;
                }
            }
            ob_start();
            imagejpeg($img, null, 75);

            return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
        }

        return strlen($raw) <= 1_500_000 ? 'data:'.$a->mime_type.';base64,'.base64_encode($raw) : null;
    }

    private function merge(string $binary, array $pdfFiles): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'sobihub_pdf_');
        file_put_contents($tmp, $binary);

        $fpdi = new \setasign\Fpdi\Fpdi;
        $skipped = [];

        try {
            $this->importFile($fpdi, $tmp, null);
            foreach ($pdfFiles as $f) {
                try {
                    $this->importFile($fpdi, $f['path'], $f['label']);
                } catch (Throwable) {
                    $skipped[] = $f['label'];
                }
            }
            if ($skipped) {
                $fpdi->AddPage();
                $fpdi->SetFont('Helvetica', 'B', 11);
                $fpdi->Cell(0, 8, 'Lampiran PDF yang tidak dapat digabung (unggah/cetak terpisah):', 0, 1);
                $fpdi->SetFont('Helvetica', '', 10);
                foreach ($skipped as $s) {
                    $fpdi->MultiCell(0, 6, '- '.$this->latin($s));
                }
            }

            return $fpdi->Output('S');
        } finally {
            @unlink($tmp);
        }
    }

    private function importFile(\setasign\Fpdi\Fpdi $fpdi, string $path, ?string $label): void
    {
        $n = $fpdi->setSourceFile($path);
        for ($i = 1; $i <= $n; $i++) {
            $tpl = $fpdi->importPage($i);
            $size = $fpdi->getTemplateSize($tpl);
            $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $fpdi->useTemplate($tpl);
            if ($label !== null) {
                $fpdi->SetFont('Helvetica', '', 7);
                $fpdi->SetTextColor(110, 110, 110);
                $fpdi->SetXY(5, $size['height'] - 7);
                $fpdi->Cell(0, 4, $this->latin($label)." (hal. $i/$n)");
                $fpdi->SetTextColor(0, 0, 0);
            }
        }
    }

    private function latin(string $s): string
    {
        return (string) (iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s) ?: $s);
    }
}
