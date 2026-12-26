<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Backup penuh satu profil (D-07 / D-33): seluruh data dalam JSON (agnostik DB: SQLite dev & MySQL prod)
 * + semua file privat yang direferensikan tabel attachments, dalam satu ZIP.
 * Tabel `users` SENGAJA tidak disertakan (berisi hash kata sandi). Pemulihan: BackupRestoreService (D-40).
 */
class BackupService
{
    public const FORMAT_VERSION = 1;

    /** Kolom desimal -> dipaksa string "x.xx" agar tidak jadi float di JSON (D-03/D-10). */
    private const DECIMALS = [
        'profiles' => ['gpa_threshold'],
        'funding_disbursements' => ['amount'],
        'monthly_allocations' => ['allocated_amount', 'carry_over_amount'],
        'transactions' => ['amount'],
        'transaction_items' => ['quantity', 'unit_price', 'line_total'],
        'academic_records' => ['ips', 'ipk'],
    ];

    public function available(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /**
     * @return array{path: string, filename: string, summary: array<string, mixed>}
     */
    public function build(Profile $profile): array
    {
        if (! $this->available()) {
            throw new RuntimeException('Ekstensi PHP zip belum terpasang.');
        }

        $disk = Storage::disk(AttachmentService::DISK);
        $now = now();
        $tmp = tempnam(sys_get_temp_dir(), 'sobihub-backup-');
        $zip = new ZipArchive;

        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat berkas ZIP sementara.');
        }

        try {
            $tables = $this->tables($profile);
            $counts = [];

            foreach ($tables as $name => $rows) {
                $counts[$name] = count($rows);
                $zip->addFromString("data/{$name}.json", $this->json($rows));
            }

            // File fisik + checksum
            $checksums = [];
            $missing = [];
            $bytes = 0;

            foreach ($tables['attachments'] as $row) {
                $relative = (string) $row['file_path'];

                if (! $disk->exists($relative)) {
                    $missing[] = $relative;

                    continue;
                }

                $absolute = $disk->path($relative);
                $entry = 'files/'.$relative;
                $zip->addFile($absolute, $entry);
                $zip->setCompressionName($entry, ZipArchive::CM_STORE); // JPG/PNG/PDF sudah terkompresi
                $checksums[] = hash_file('sha256', $absolute).'  '.$entry;
                $bytes += (int) filesize($absolute);
            }

            $summary = [
                'tabel' => count($counts),
                'baris' => array_sum($counts),
                'file' => count($checksums),
                'file_hilang' => count($missing),
                'ukuran_file_mb' => round($bytes / 1048576, 2),
            ];

            $manifest = [
                'app' => config('app.name', 'SoBiHub'),
                'format_version' => self::FORMAT_VERSION,
                'created_at' => $now->toIso8601String(),
                'profile' => ['id' => $profile->id, 'name' => $profile->name, 'nim' => $profile->nim],
                'tables' => $counts,
                'files' => ['count' => count($checksums), 'bytes' => $bytes, 'missing' => $missing],
                'excluded' => ['users'],
            ];

            $zip->addFromString('manifest.json', $this->json($manifest));
            $zip->addFromString('checksums.sha256', implode("\n", $checksums).($checksums ? "\n" : ''));
            $zip->addFromString('BACA-SAYA.txt', $this->readme());

            if (! $zip->close()) {
                throw new RuntimeException('Gagal menutup berkas ZIP backup.');
            }
        } catch (\Throwable $e) {
            @$zip->close();
            @unlink($tmp);
            throw $e;
        }

        return [
            'path' => $tmp,
            'filename' => 'sobihub-backup-'.$now->format('Ymd-His').'.zip',
            'summary' => $summary,
        ];
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    private function tables(Profile $profile): array
    {
        $own = fn (string $table) => $this->rows($table, DB::table($table)->where('profile_id', $profile->id));

        $disbursementIds = DB::table('funding_disbursements')->where('profile_id', $profile->id)->pluck('id');
        $transactionIds = DB::table('transactions')->where('profile_id', $profile->id)->select('id');

        return [
            'profiles' => $this->rows('profiles', DB::table('profiles')->where('id', $profile->id)),
            'expense_categories' => $this->rows('expense_categories', DB::table('expense_categories')),
            'funding_disbursements' => $own('funding_disbursements'),
            'monthly_allocations' => $this->rows(
                'monthly_allocations', DB::table('monthly_allocations')->whereIn('disbursement_id', $disbursementIds)
            ),
            'transactions' => $own('transactions'),
            'transaction_items' => $this->rows('transaction_items', DB::table('transaction_items')->whereIn('transaction_id', $transactionIds)),
            'attachments' => $own('attachments'),
            'academic_records' => $own('academic_records'),
            'activities' => $own('activities'),
            'reports' => $own('reports'),
            'audit_logs' => $own('audit_logs'),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function rows(string $table, \Illuminate\Database\Query\Builder $query): array
    {
        $decimals = self::DECIMALS[$table] ?? [];

        return $query->orderBy('id')->get()->map(function ($row) use ($decimals) {
            $row = (array) $row;

            foreach ($decimals as $column) {
                if (isset($row[$column]) && is_numeric($row[$column])) {
                    $row[$column] = sprintf('%.2f', (float) $row[$column]);
                }
            }

            return $row;
        })->all();
    }

    private function json(mixed $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    private function readme(): string
    {
        return <<<'TXT'
        BACKUP PENUH SoBiHub
        ====================
        manifest.json     Ringkasan: waktu, profil, jumlah baris per tabel, daftar file yang hilang dari disk.
        data/*.json       Isi tabel milik profil ini (satu berkas per tabel; nominal uang berupa string "x.xx").
                          transaction_items.json = rincian belanja per pengeluaran.
        files/            Semua lampiran privat (struk, KRS/KHS, foto kegiatan, bukti dana), path sama dengan
                          storage/app/private di server.
        checksums.sha256  Periksa keutuhan file:  sha256sum -c checksums.sha256   (jalankan di folder hasil ekstrak)

        Catatan:
        - Tabel `users` tidak disertakan (berisi hash kata sandi). Akun dibuat ulang lewat seeder / .env.
        - Pemulihan: Pengaturan → "Pulihkan dari backup" (mengganti data profil dengan isi ZIP ini; hanya untuk profil/NIM yang sama).
        - Simpan ZIP ini di tempat aman (berisi dokumen pribadi: struk, KRS/KHS, bukti rekening).
        TXT;
    }
}
