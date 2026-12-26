<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Report;
use App\Support\Money;
use App\Support\TransactionTable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Ekspor tanpa dependensi baru: teks siap salin, CSV (pengganti tab Excel), dan bundle ZIP.
 * PDF & .xlsx butuh paket composer - Fase 3b.
 */
class ReportExportService
{
    public function copyText(array $data, array $narrative): string
    {
        $m = $data['meta'];
        $i = $data['identity'];
        $f = $data['finance'];
        $n = fn(?string $s) => ($s === null || $s === '') ? '-' : $s;
        $d = fn(string $s) => Carbon::parse($s)->format('d/m/Y');

        $out = [];
        $out[] = strtoupper($m['type_label']) . ' - ' . $m['period_label'];
        $out[] = str_repeat('=', 40);
        $out[] = 'Nama           : ' . $i['name'];
        $out[] = 'NIM            : ' . $n($i['nim']);
        $out[] = 'Program Studi  : ' . $i['program_study'];
        $out[] = 'Fakultas       : ' . $n($i['faculty']);
        $out[] = 'Perguruan Tinggi: ' . $i['university'];
        $out[] = 'Angkatan       : ' . $i['cohort_year'] . (($i['batch_name'] ?? null) ? ' (' . $i['batch_name'] . ')' : '');
        $out[] = 'Status Kuliah  : ' . $n($i['academic_status']);
        $out[] = '';
        $out[] = 'A. RINGKASAN KEUANGAN';
        $out[] = 'Pengeluaran Biaya Hidup : ' . Money::rupiah($f['living']['total']) . (Money::toCents($f['living']['allocated']) > 0 ? ' (plafon ' . Money::rupiah($f['living']['allocated']) . ')' : '');
        $out[] = 'Pengeluaran UKT/SPP     : ' . Money::rupiah($f['ukt']['total']);
        $out[] = 'Sisa dana akhir periode : Biaya Hidup ' . Money::rupiah($f['balance_end']['living']) . ' · UKT/SPP ' . Money::rupiah($f['balance_end']['ukt']);

        foreach (['living' => 'B. RINCIAN BIAYA HIDUP', 'ukt' => 'C. RINCIAN UKT / SPP'] as $pocket => $title) {
            $out[] = '';
            $out[] = $title;
            if ($f[$pocket]['rows'] === []) {
                $out[] = '(tidak ada transaksi)';
                continue;
            }
            foreach ($f[$pocket]['rows'] as $k => $r) {
                $out[] = ($k + 1) . '. ' . $d($r['date']) . ' | ' . $r['category'] . ' | ' . $r['description'] . ($r['merchant'] ? ' (' . $r['merchant'] . ')' : '') . ' | ' . Money::rupiah($r['amount']) . ' | ' . $r['receipt'];
                foreach ($r['items'] ?? [] as $it) {
                    $out[] = '     - ' . $it['name'] . ' (' . Money::qtyUnit($it['quantity'], $it['unit'] ?? null) . ' x ' . Money::rupiah($it['unit_price']) . ') = ' . Money::rupiah($it['line_total'])
                        . ($it['category'] !== $r['category'] ? ' [' . $it['category'] . ']' : '');
                }
            }
            $out[] = 'Total: ' . Money::rupiah($f[$pocket]['total']);
        }

        $out[] = '';
        $out[] = 'D. KEGIATAN';
        $out[] = $narrative['kegiatan'] ?? '';
        if (trim($narrative['akademik'] ?? '') !== '') {
            $out[] = '';
            $out[] = 'E. PERKEMBANGAN AKADEMIK';
            $out[] = $narrative['akademik'];
        }
        $out[] = '';
        $out[] = 'F. RINGKASAN NARASI';
        $out[] = $narrative['keuangan'] ?? '';
        if (trim($narrative['catatan'] ?? '') !== '') {
            $out[] = '';
            $out[] = 'G. KENDALA / CATATAN';
            $out[] = $narrative['catatan'];
        }

        return implode("\n", $out) . "\n";
    }

    /** @return array<string, string> nama file => isi CSV */
    public function csvFiles(array $data): array
    {
        $f = $data['finance'];
        $tx = fn(array $rows) => TransactionTable::build($rows, fn(string $v) => $v)['rows'];

        return [
            '00_Ringkasan.csv' => $this->csv([
                ['Laporan', $data['meta']['type_label'] . ' - ' . $data['meta']['period_label']],
                ['Nama', $data['identity']['name']],
                ['NIM', $data['identity']['nim']],
                ['Pengeluaran Biaya Hidup', $f['living']['total']],
                ['Plafon Biaya Hidup', $f['living']['allocated']],
                ['Pengeluaran UKT/SPP', $f['ukt']['total']],
                ['Sisa Biaya Hidup (akhir periode)', $f['balance_end']['living']],
                ['Sisa UKT/SPP (akhir periode)', $f['balance_end']['ukt']],
            ]),
            '00_Rincian_Biaya_Hidup.csv' => $this->csv($tx($f['living']['rows'])),
            '00_Rincian_UKT.csv' => $this->csv($tx($f['ukt']['rows'])),
            '00_Log_Aktivitas.csv' => $this->csv(array_merge(
                [['Mulai', 'Selesai', 'Kategori', 'Judul', 'Penyelenggara', 'Peran', 'Lokasi', 'Progres', 'Ringkasan']],
                array_map(fn($a) => [$a['start'], $a['end'], $a['type_label'], $a['title'], $a['organizer'], $a['role'], $a['location'], $a['progress'], $a['summary']], $data['activities'])
            )),
        ];
    }

    public function zipAvailable(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /** Bangun ZIP di file sementara; pemanggil wajib menghapusnya setelah dikirim. */
    public function zip(Report $report, array $data, array $narrative): string
    {
        if (! $this->zipAvailable()) {
            throw new RuntimeException('Ekstensi PHP zip belum terpasang di container.');
        }

        $path = tempnam(sys_get_temp_dir(), 'sobihub_');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat berkas ZIP.');
        }

        $zip->addFromString('00_Laporan.txt', $this->copyText($data, $narrative));
        foreach ($this->csvFiles($data) as $name => $content) {
            $zip->addFromString($name, $content);
        }

        // [attachment id => folder + prefix]
        $wanted = [];
        foreach (['living', 'ukt'] as $pocket) {
            foreach ($data['finance'][$pocket]['rows'] as $r) {
                foreach ($r['files'] as $file) {
                    $wanted[$file['id']] = '01_Struk/' . $r['date'];
                }
            }
        }
        foreach ($data['activities'] as $a) {
            foreach ($a['photos'] as $p) {
                $wanted[$p['id']] = '02_Dokumentasi/' . $a['start'] . '_' . $this->safe($a['title']);
            }
        }
        foreach ($data['academic']['records'] as $r) {
            foreach ($r['docs'] as $doc) {
                foreach ($doc['files'] as $file) {
                    $wanted[$file['id']] = '03_Akademik/Sem' . $r['semester_no'] . '_' . strtoupper($doc['slot']);
                }
            }
        }

        $disk = Storage::disk(AttachmentService::DISK);
        $attachments = Attachment::whereIn('id', array_keys($wanted))->where('profile_id', $report->profile_id)->get();
        foreach ($attachments as $att) {
            if (! $disk->exists($att->file_path)) {
                continue;
            }
            $zip->addFile($disk->path($att->file_path), $wanted[$att->id] . '_' . $att->id . '_' . $this->safe($att->original_name));
        }

        $zip->close();

        return $path;
    }

    private function safe(string $name): string
    {
        return trim(preg_replace('/[^A-Za-z0-9._-]+/', '_', $name), '_') ?: 'file';
    }

    private function csv(array $rows): string
    {
        $h = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($h, $row, ',', '"', '');
        }
        rewind($h);
        $content = stream_get_contents($h);
        fclose($h);

        return "\xEF\xBB\xBF" . $content; // BOM agar Excel membaca UTF-8
    }
}
