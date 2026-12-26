<?php

namespace App\Support;

/**
 * Tabel datar rincian transaksi laporan untuk CSV & Excel. Kolom Nominal hanya diisi baris transaksi,
 * sedangkan baris item memakai kolom tersendiri (Jumlah/Harga/Subtotal Item) agar SUM kolom Nominal tidak dobel.
 * Kolom tambahan hanya muncul bila ada transaksi yang punya rincian, jadi tabel lama tidak berubah.
 */
final class TransactionTable
{
    /**
     * @param array<int, array<string, mixed>> $rows baris dari ReportDataService (finance.*.rows)
     * @param callable(string): mixed $money   format uang untuk sel (string "x.xx" => nilai sel)
     * @param (callable(string): mixed)|null $qty format jumlah item (bawaan: teks ringkas "2" / "1,5"; satuan di kolom sendiri)
     * @return array{rows: array<int, array<int, mixed>>, item_rows: int[], has_items: bool} item_rows = indeks (0-based, header = 0) baris item
     */
    public static function build(array $rows, callable $money, ?callable $qty = null): array
    {
        $qty ??= fn (string $q) => Money::qty($q);
        $hasItems = false;
        foreach ($rows as $r) {
            if (($r['items'] ?? []) !== []) {
                $hasItems = true;
                break;
            }
        }

        $header = ['Tanggal', 'Kategori', 'Merchant', 'Deskripsi', 'Metode', 'Nominal', 'Status Bukti'];
        if ($hasItems) {
            array_push($header, 'Jumlah Item', 'Satuan', 'Harga Satuan', 'Subtotal Item');
        }

        $out = [$header];
        $itemRows = [];

        foreach ($rows as $r) {
            $line = [$r['date'], $r['category'], $r['merchant'], $r['description'], $r['method'], $money($r['amount']), $r['receipt']];
            if ($hasItems) {
                array_push($line, null, null, null, null);
            }
            $out[] = $line;

            foreach ($r['items'] ?? [] as $it) {
                $itemRows[] = count($out);
                $out[] = [
                    $r['date'], $it['category'], null, '   - '.$it['name'], null, null, null,
                    $qty($it['quantity']), $it['unit'] ?? null, $money($it['unit_price']), $money($it['line_total']),
                ];
            }
        }

        return ['rows' => $out, 'item_rows' => $itemRows, 'has_items' => $hasItems];
    }
}
