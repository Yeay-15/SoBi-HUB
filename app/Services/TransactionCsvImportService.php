<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\Pocket;
use App\Models\AuditLog;
use App\Models\ExpenseCategory;
use App\Models\Profile;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Impor CSV pengeluaran (PRD: "Impor CSV untuk migrasi catatan lama").
 *
 * Alur dua langkah: parse() memvalidasi tiap baris tanpa menyimpan apa pun (pratinjau);
 * commit() menyimpan baris valid dalam satu transaksi DB lewat TransactionService::create()
 * sehingga aturan status bukti (D-06) dan periode laporan sama persis dengan input manual.
 * Lampiran tidak bisa diimpor: baris masuk sebagai "Menunggu Struk" (atau "Nota Mandiri").
 */
class TransactionCsvImportService
{
    public const TEMPLATE_HEADER = ['tanggal', 'nominal', 'pos', 'kategori', 'metode', 'merchant', 'deskripsi', 'status_bukti'];

    /** kolom (kunci kanonik) => alias header yang dikenali (sudah dinormalisasi: huruf kecil, tanpa simbol) */
    private const ALIASES = [
        'tanggal' => ['tanggal', 'tgl', 'date', 'txdate', 'tanggaltransaksi'],
        'nominal' => ['nominal', 'jumlah', 'amount', 'harga', 'total'],
        'pos' => ['pos', 'posdana', 'pocket'],
        'kategori' => ['kategori', 'category'],
        'metode' => ['metode', 'metodebayar', 'pembayaran', 'payment', 'paymentmethod'],
        'merchant' => ['merchant', 'toko', 'tempat'],
        'deskripsi' => ['deskripsi', 'keterangan', 'description', 'uraian'],
        'status_bukti' => ['statusbukti', 'bukti', 'status', 'receiptstatus'],
    ];

    private const REQUIRED = ['tanggal', 'nominal', 'kategori', 'deskripsi'];

    public function __construct(private TransactionService $transactions) {}

    /**
     * @return array{fatal: ?string, rows: array<int, array<string, mixed>>, summary: array<string, int>}
     *
     * Tiap baris: line (nomor baris di file), raw (nilai mentah), data (siap simpan / null bila galat),
     * errors (string[]), category (nama kanonik), duplicate (?string alasan).
     */
    public function parse(string $path, Profile $profile): array
    {
        $records = $this->readRecords($path);

        if ($records === null) {
            return $this->fatal('File tidak dapat dibaca sebagai CSV.');
        }

        if ($records === []) {
            return $this->fatal('File kosong.');
        }

        $header = array_shift($records)['cells'];
        $columns = $this->mapHeader($header);
        $missing = array_values(array_diff(self::REQUIRED, array_keys($columns)));

        if ($missing !== []) {
            return $this->fatal('Kolom wajib tidak ditemukan: '.implode(', ', $missing).'. Gunakan template yang disediakan.');
        }

        $max = (int) config('sobihub.import.max_rows', 500);
        $records = array_filter($records, fn ($r) => $r['cells'] !== null); // buang baris kosong

        if (count($records) === 0) {
            return $this->fatal('Tidak ada baris data di bawah header.');
        }

        if (count($records) > $max) {
            return $this->fatal("Maksimal {$max} baris per impor (file ini {$this->n(count($records))} baris). Pecah menjadi beberapa file.");
        }

        $categories = $this->categoryIndex();
        $rows = [];

        foreach ($records as $record) {
            $rows[] = $this->parseRow($record['line'], $record['cells'], $columns, $categories);
        }

        $rows = $this->markDuplicates($rows, $profile);

        return ['fatal' => null, 'rows' => $rows, 'summary' => $this->summarize($rows)];
    }

    /**
     * Simpan baris valid. Baris yang ditandai duplikat dilewati kecuali $includeDuplicates.
     * Duplikat dihitung ulang terhadap DB saat ini (data bisa berubah sejak pratinjau).
     *
     * @param  array<int, array<string, mixed>>  $rows hasil parse() (hanya yang punya 'data')
     * @return array{created: int, skipped_duplicates: int}
     */
    public function commit(Profile $profile, array $rows, bool $includeDuplicates, string $filename = ''): array
    {
        $rows = $this->markDuplicates($rows, $profile);
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($profile, $rows, $includeDuplicates, &$created, &$skipped) {
            AuditLog::withoutRecording(function () use ($profile, $rows, $includeDuplicates, &$created, &$skipped) {
                foreach ($rows as $row) {
                    if ($row['data'] === null) {
                        continue;
                    }

                    if ($row['duplicate'] !== null && ! $includeDuplicates) {
                        $skipped++;

                        continue;
                    }

                    $this->transactions->create($profile, $row['data']);
                    $created++;
                }
            });
        });

        if ($created > 0) {
            AuditLog::record(
                'import', null,
                "Impor CSV pengeluaran: {$created} baris".($filename !== '' ? " dari {$filename}" : ''),
                ['dibuat' => $created, 'duplikat_dilewati' => $skipped],
                $profile->id
            );
        }

        return ['created' => $created, 'skipped_duplicates' => $skipped];
    }

    /** Isi file template (BOM + pemisah ';' agar langsung terbaca benar di Excel lokal Indonesia). */
    public function template(): string
    {
        $lines = [
            self::TEMPLATE_HEADER,
            ['2026-12-05', '25000', 'living', 'Makan & Konsumsi', 'qris', 'Warung Bu Sri', 'Makan siang', 'pending'],
            ['06/12/2026', '1.250.000', '', 'UKT / SPP', 'transfer', '', 'Cicilan UKT semester genap', 'self_declared'],
        ];

        $out = "\xEF\xBB\xBF";
        foreach ($lines as $cells) {
            $out .= implode(';', array_map(fn ($c) => $this->csvCell($c), $cells))."\r\n";
        }

        return $out;
    }

    // ───────────────────────── parsing ─────────────────────────

    /** @return array<int, array{line: int, cells: ?array<int, string>}>|null */
    private function readRecords(string $path): ?array
    {
        $raw = @file_get_contents($path);

        if ($raw === false) {
            return null;
        }

        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);

        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252'); // CSV dari Excel versi lama
        }

        $firstLine = strtok($raw, "\n") ?: '';
        $counts = [';' => substr_count($firstLine, ';'), ',' => substr_count($firstLine, ','), "\t" => substr_count($firstLine, "\t")];
        arsort($counts);
        $delimiter = (string) array_key_first($counts);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $raw);
        rewind($stream);

        $records = [];
        $line = 0;

        while (($cells = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $line++;
            $isBlank = $cells === [null] || count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0;
            $records[] = ['line' => $line, 'cells' => $isBlank ? null : array_map(fn ($c) => trim((string) $c), $cells)];
        }

        fclose($stream);

        // header = baris pertama yang tidak kosong
        while ($records !== [] && $records[0]['cells'] === null) {
            array_shift($records);
        }

        return $records;
    }

    /** @return array<string, int> kunci kanonik => indeks kolom */
    private function mapHeader(array $header): array
    {
        $map = [];

        foreach ($header as $index => $title) {
            $key = $this->normalizeKey((string) $title);

            foreach (self::ALIASES as $canonical => $aliases) {
                if (! isset($map[$canonical]) && in_array($key, $aliases, true)) {
                    $map[$canonical] = $index;
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<string, int>  $columns
     * @param  array<string, ExpenseCategory>  $categories indeks nama ternormalisasi
     */
    private function parseRow(int $line, array $cells, array $columns, array $categories): array
    {
        $get = fn (string $key): string => isset($columns[$key]) ? trim((string) ($cells[$columns[$key]] ?? '')) : '';
        $raw = array_combine(
            array_keys(self::ALIASES),
            array_map($get, array_keys(self::ALIASES))
        );
        $errors = [];

        $date = $this->parseDate($raw['tanggal']);
        if ($date === null) {
            $errors[] = 'Tanggal tidak valid (pakai 2026-12-05 atau 05/12/2026, tahun 2020–2100).';
        }

        $amount = $this->parseAmount($raw['nominal']);
        if ($amount === null) {
            $errors[] = 'Nominal tidak valid (angka positif, mis. 25000 atau Rp 25.000).';
        }

        $category = $categories[$this->normalizeKey($raw['kategori'])] ?? null;
        if ($raw['kategori'] === '') {
            $errors[] = 'Kategori kosong.';
        } elseif ($category === null) {
            $errors[] = "Kategori \"{$raw['kategori']}\" tidak dikenal.";
        }

        $pocket = null;
        if ($raw['pos'] !== '') {
            $pocket = $this->parsePocket($raw['pos']);
            if ($pocket === null) {
                $errors[] = "Pos \"{$raw['pos']}\" tidak dikenal (living/biaya hidup atau ukt).";
            }
        }
        if ($category !== null && $pocket === null && $raw['pos'] === '') {
            $pocket = $category->pocket;
        }
        if ($category !== null && $pocket !== null && $category->pocket !== $pocket) {
            $errors[] = "Kategori \"{$category->name}\" termasuk pos {$category->pocket->label()}, bukan {$pocket->label()}.";
        }
        if ($pocket === Pocket::Program) {
            $errors[] = 'Pos Program Lingkungan belum bisa dipakai untuk pengeluaran.';
        }

        $method = $raw['metode'] === '' ? PaymentMethod::Cash : $this->parseMethod($raw['metode']);
        if ($method === null) {
            $errors[] = "Metode bayar \"{$raw['metode']}\" tidak dikenal (qris, transfer, ewallet, cash).";
        }

        if ($raw['deskripsi'] === '') {
            $errors[] = 'Deskripsi kosong.';
        } elseif (mb_strlen($raw['deskripsi']) > 255) {
            $errors[] = 'Deskripsi lebih dari 255 karakter.';
        }

        if (mb_strlen($raw['merchant']) > 120) {
            $errors[] = 'Merchant lebih dari 120 karakter.';
        }

        $status = $this->parseStatus($raw['status_bukti']);
        if ($status === null) {
            $errors[] = "Status bukti \"{$raw['status_bukti']}\" tidak valid (kosong/pending atau self_declared; lampiran diunggah manual setelah impor).";
        }

        $data = null;
        if ($errors === []) {
            $data = [
                'tx_date' => $date,
                'amount' => $amount,
                'pocket' => $pocket->value,
                'category_id' => $category->id,
                'payment_method' => $method->value,
                'merchant' => $raw['merchant'] !== '' ? $raw['merchant'] : null,
                'description' => $raw['deskripsi'],
                'receipt_status' => $status,
            ];
        }

        return [
            'line' => $line,
            'raw' => $raw,
            'data' => $data,
            'errors' => $errors,
            'category' => $category?->name,
            'duplicate' => null,
        ];
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T]\d{1,2}:\d{2}(?::\d{2})?)?$/', $value, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4}|\d{2})$/', $value, $m)) {
            [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            $y = $y < 100 ? 2000 + $y : $y;
        } else {
            return null;
        }

        if ($y < 2020 || $y > 2100 || ! checkdate($mo, $d, $y)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }

    /** Terima "25000", "25.000", "Rp 25.000,50", "25,000.50"; kembalikan "x.xx" atau null. */
    public function parseAmount(string $value): ?string
    {
        $s = preg_replace('/^(rp\.?|idr)\s*/i', '', trim($value));
        $s = str_replace(["\u{00A0}", ' '], '', (string) $s);

        if ($s === '' || ! preg_match('/^[\d.,]+$/', $s)) {
            return null;
        }

        $dot = strrpos($s, '.');
        $comma = strrpos($s, ',');

        if ($dot !== false && $comma !== false) {
            $pos = max($dot, $comma);
            $int = preg_replace('/[.,]/', '', substr($s, 0, $pos));
            $dec = substr($s, $pos + 1);
        } elseif ($dot === false && $comma === false) {
            [$int, $dec] = [$s, ''];
        } else {
            $sep = $dot !== false ? '.' : ',';
            $pos = $dot !== false ? $dot : $comma;
            $after = substr($s, $pos + 1);

            if (substr_count($s, $sep) > 1 || strlen($after) === 3) { // pemisah ribuan
                [$int, $dec] = [str_replace($sep, '', $s), ''];
            } else {
                [$int, $dec] = [substr($s, 0, $pos), $after];
            }
        }

        if (strlen($dec) > 2 || ! ctype_digit($dec === '' ? '0' : $dec) || ($int !== '' && ! ctype_digit($int))) {
            return null;
        }

        $int = ltrim($int, '0');

        if (strlen($int) > 13) {
            return null;
        }

        $cents = ((int) ($int === '' ? '0' : $int)) * 100 + (int) str_pad($dec, 2, '0');

        return $cents >= 1 ? Money::fromCents($cents) : null;
    }

    private function parsePocket(string $value): ?Pocket
    {
        return match ($this->normalizeKey($value)) {
            'living', 'hidup', 'biayahidup' => Pocket::Living,
            'ukt', 'spp', 'uktspp' => Pocket::Ukt,
            'program', 'programlingkungan' => Pocket::Program,
            default => null,
        };
    }

    private function parseMethod(string $value): ?PaymentMethod
    {
        return match ($this->normalizeKey($value)) {
            'qris' => PaymentMethod::Qris,
            'transfer', 'tf', 'bank', 'transferbank' => PaymentMethod::Transfer,
            'ewallet', 'dompetdigital' => PaymentMethod::Ewallet,
            'cash', 'tunai' => PaymentMethod::Cash,
            default => null,
        };
    }

    private function parseStatus(string $value): ?string
    {
        return match ($this->normalizeKey($value)) {
            '', 'pending', 'menunggu', 'menunggustruk' => 'pending',
            'selfdeclared', 'notamandiri', 'mandiri' => 'self_declared',
            default => null,
        };
    }

    // ───────────────────────── duplikat & ringkasan ─────────────────────────

    /**
     * Duplikat = tanggal & nominal sama (selaras D-14), baik terhadap DB maupun baris lebih awal di file.
     * Hanya penanda; baris tidak dibuang.
     */
    private function markDuplicates(array $rows, Profile $profile): array
    {
        $dates = array_values(array_filter(array_column(array_column($rows, 'data'), 'tx_date')));
        $existing = $dates === [] ? collect() : Transaction::query()
            ->where('profile_id', $profile->id)
            ->whereDate('tx_date', '>=', min($dates))
            ->whereDate('tx_date', '<=', max($dates))
            ->get(['tx_date', 'amount', 'description'])
            ->groupBy(fn ($t) => $t->tx_date->format('Y-m-d').'|'.Money::toCents($t->amount));

        $seen = [];

        foreach ($rows as $i => $row) {
            $rows[$i]['duplicate'] = null;

            if ($row['data'] === null) {
                continue;
            }

            $key = $row['data']['tx_date'].'|'.Money::toCents($row['data']['amount']);

            if ($existing->has($key)) {
                $rows[$i]['duplicate'] = 'Mirip data yang sudah ada: "'.$existing[$key]->first()->description.'".';
            } elseif (isset($seen[$key])) {
                $rows[$i]['duplicate'] = "Mirip baris {$seen[$key]} di file ini.";
            }

            $seen[$key] ??= $row['line'];
        }

        return $rows;
    }

    private function summarize(array $rows): array
    {
        $valid = array_filter($rows, fn ($r) => $r['data'] !== null);

        return [
            'total' => count($rows),
            'valid' => count($valid),
            'invalid' => count($rows) - count($valid),
            'duplicate' => count(array_filter($valid, fn ($r) => $r['duplicate'] !== null)),
        ];
    }

    // ───────────────────────── util ─────────────────────────

    /** @return array<string, ExpenseCategory> */
    private function categoryIndex(): array
    {
        $index = [];

        foreach (ExpenseCategory::where('is_active', true)->get() as $category) {
            $index[$this->normalizeKey($category->name)] = $category;
        }

        return $index;
    }

    private function normalizeKey(string $value): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(trim($value))) ?? '';
    }

    private function csvCell(string $value): string
    {
        return preg_match('/[;"\r\n]/', $value) ? '"'.str_replace('"', '""', $value).'"' : $value;
    }

    private function n(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private function fatal(string $message): array
    {
        return ['fatal' => $message, 'rows' => [], 'summary' => ['total' => 0, 'valid' => 0, 'invalid' => 0, 'duplicate' => 0]];
    }
}
