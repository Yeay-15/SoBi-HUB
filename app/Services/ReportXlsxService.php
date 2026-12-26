<?php

namespace App\Services;

use App\Support\Money;
use App\Support\TransactionTable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Excel 4 tab (phpoffice/phpspreadsheet). Teks selalu ditulis sebagai string agar "=..." tidak jadi formula. */
class ReportXlsxService
{
    public function available(): bool
    {
        return class_exists(Spreadsheet::class);
    }

    /** Menulis ke file sementara; pemanggil menghapusnya setelah dikirim. */
    public function build(array $data): string
    {
        $f = $data['finance'];
        $ss = new Spreadsheet;

        $this->sheet($ss->getActiveSheet(), 'Ringkasan', [
            ['Laporan', $data['meta']['type_label'].' - '.$data['meta']['period_label']],
            ['Nama', $data['identity']['name']], ['NIM', $data['identity']['nim']],
            ['Program Studi', $data['identity']['program_study']], ['Perguruan Tinggi', $data['identity']['university']],
            ['Pengeluaran Biaya Hidup', $this->num($f['living']['total'])],
            ['Plafon Biaya Hidup', $this->num($f['living']['allocated'])],
            ['Pengeluaran UKT/SPP', $this->num($f['ukt']['total'])],
            ['Sisa Biaya Hidup (akhir periode)', $this->num($f['balance_end']['living'])],
            ['Sisa UKT/SPP (akhir periode)', $this->num($f['balance_end']['ukt'])],
        ], [], false);

        // Baris item (bila ada) ditaruh di bawah transaksinya sebagai grup outline Excel yang bisa dilipat (+/-).
        foreach (['Rincian Biaya Hidup' => 'living', 'Rincian UKT' => 'ukt'] as $title => $pocket) {
            $table = TransactionTable::build($f[$pocket]['rows'], fn (string $v) => $this->num($v), fn (string $q) => (float) $q);
            $this->sheet(
                $ss->createSheet(), $title, $table['rows'],
                $table['has_items'] ? [5, 9, 10] : [5],
                true, $table['item_rows'],
            );
        }
        $this->sheet($ss->createSheet(), 'Log Aktivitas', array_merge(
            [['Mulai', 'Selesai', 'Kategori', 'Judul', 'Penyelenggara', 'Peran', 'Lokasi', 'Progres', 'Ringkasan']],
            array_map(fn ($a) => [$a['start'], $a['end'], $a['type_label'], $a['title'], $a['organizer'], $a['role'], $a['location'], $a['progress'], $a['summary']], $data['activities'])
        ), []);

        $ss->setActiveSheetIndex(0);
        $path = tempnam(sys_get_temp_dir(), 'sobihub_xlsx_');
        (new Xlsx($ss))->save($path);

        return $path;
    }

    private function num(string $money): float
    {
        return Money::toCents($money) / 100;
    }

    /**
     * @param int[] $moneyCols indeks kolom (0-based) berformat ribuan
     * @param int[] $outlineRows indeks baris (0-based) yang dijadikan grup outline level 1 (bisa dilipat)
     */
    private function sheet(Worksheet $ws, string $title, array $rows, array $moneyCols, bool $header = true, array $outlineRows = []): void
    {
        $ws->setTitle($title);
        $maxCol = 0;

        foreach ($rows as $r => $row) {
            foreach (array_values($row) as $c => $value) {
                $coord = [$c + 1, $r + 1];
                if (is_int($value) || is_float($value)) {
                    $ws->setCellValue($coord, $value);
                } elseif ($value !== null && $value !== '') {
                    $ws->setCellValueExplicit($coord, (string) $value, DataType::TYPE_STRING);
                }
                $maxCol = max($maxCol, $c + 1);
            }
        }

        if ($header && $rows) {
            $ws->getStyle([1, 1, $maxCol, 1])->getFont()->setBold(true);
        }
        if (! $header) {
            $ws->getStyle([1, 1, 1, count($rows)])->getFont()->setBold(true);
            $ws->getStyle([2, 6, 2, count($rows)])->getNumberFormat()->setFormatCode('#,##0');
        }
        if ($outlineRows !== []) {
            $ws->setShowSummaryBelow(false); // tombol +/- di baris transaksi (atas), bukan di bawah item
            foreach ($outlineRows as $r) {
                $ws->getRowDimension($r + 1)->setOutlineLevel(1);
            }
        }
        foreach ($moneyCols as $c) {
            $ws->getStyle([$c + 1, 2, $c + 1, max(2, count($rows))])->getNumberFormat()->setFormatCode('#,##0');
        }
        for ($c = 1; $c <= $maxCol; $c++) {
            $ws->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
    }
}
