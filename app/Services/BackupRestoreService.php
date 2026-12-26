<?php

namespace App\Services;

use App\Enums\DocSlot;
use App\Exceptions\BackupRestoreException;
use App\Models\AcademicRecord;
use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\FundingDisbursement;
use App\Models\Profile;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use JsonException;
use Throwable;
use ZipArchive;

/**
 * Pulihkan dari backup ZIP buatan BackupService (D-40).
 *
 * Semantik: data milik profil yang login DIGANTI seluruhnya dengan isi backup. ID baris dipertahankan
 * (snapshot laporan yang sudah "Dilaporkan" menyimpan id lampiran, D-30). Karena itu pemulihan ditolak
 * bila ada id yang sudah dipakai profil lain. `audit_logs` tidak dipulihkan (riwayat tambah-saja);
 * satu entri `restore` ditambahkan. `users` memang tidak ada di backup.
 *
 * Isi ZIP tidak dipercaya: tidak ada ekstraksi berdasarkan nama entri (zip-slip mustahil), path file,
 * mime, slot dan tipe pemilik lampiran divalidasi dengan daftar putih, dan setiap file diverifikasi
 * terhadap checksums.sha256 sebelum ada perubahan apa pun.
 */
class BackupRestoreService
{
    private const REQUIRED = [
        'profiles', 'expense_categories', 'funding_disbursements', 'monthly_allocations',
        'transactions', 'academic_records', 'activities', 'attachments', 'reports',
    ];

    /** tabel yang boleh tidak ada di ZIP (backup dibuat sebelum fitur rincian belanja) => dianggap kosong */
    private const OPTIONAL = ['transaction_items'];

    /** tabel ber-profile_id yang diganti (urutan hapus = urutan ini; lampiran dihapus lebih dulu terpisah) */
    private const PROFILE_TABLES = ['funding_disbursements', 'transactions', 'academic_records', 'activities', 'attachments', 'reports'];

    /** attachable_type (FQCN, D-16) yang boleh dipulihkan => tabel pemilik */
    private const OWNERS = [
        FundingDisbursement::class => 'funding_disbursements',
        Transaction::class => 'transactions',
        AcademicRecord::class => 'academic_records',
        Activity::class => 'activities',
    ];

    private const MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    private const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    public function available(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /**
     * Validasi penuh tanpa mengubah apa pun. Melempar BackupRestoreException bila backup tidak layak dipulihkan.
     *
     * @return array{data: array<string, array>, files: array<string, string>, summary: array<string, mixed>}
     */
    public function inspect(string $zipPath, Profile $profile): array
    {
        $zip = $this->open($zipPath);

        try {
            $manifest = $this->jsonEntry($zip, 'manifest.json');
            $version = (int) ($manifest['format_version'] ?? 0);

            if ($version < 1 || $version > BackupService::FORMAT_VERSION) {
                throw new BackupRestoreException("Versi format backup ({$version}) tidak didukung aplikasi ini.");
            }

            $this->guardSize($zip);

            $data = [];
            foreach (array_merge(self::REQUIRED, self::OPTIONAL) as $table) {
                if (in_array($table, self::OPTIONAL, true) && $zip->locateName("data/{$table}.json") === false) {
                    $data[$table] = [];

                    continue;
                }

                $rows = $this->jsonEntry($zip, "data/{$table}.json");

                if (! array_is_list($rows) || count(array_filter($rows, 'is_array')) !== count($rows)) {
                    throw new BackupRestoreException("Isi data/{$table}.json tidak valid.");
                }

                $data[$table] = $rows;
            }

            $owner = $data['profiles'][0] ?? null;
            if (count($data['profiles']) !== 1 || ($owner['nim'] ?? null) !== $profile->nim) {
                throw new BackupRestoreException(
                    'Backup ini milik profil lain (NIM '.($owner['nim'] ?? '-').'), bukan profil yang sedang login. Pemulihan dibatalkan.'
                );
            }

            $this->validateRows($data);
            $this->guardCollisions($data, $profile);
            $files = $this->verifyFiles($zip, $data['attachments']);

            return [
                'data' => $data,
                'files' => $files,
                'summary' => [
                    'created_at' => $manifest['created_at'] ?? null,
                    'backup' => $this->counts($data),
                    'current' => $this->currentCounts($profile),
                    'files' => count($files),
                    'files_missing' => count($data['attachments']) - $this->attachmentsWithFiles($data['attachments'], $files),
                ],
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Ganti data profil dengan isi backup. Urutan aman: validasi → tulis file baru → transaksi DB → hapus file lama.
     *
     * @return array<string, mixed> ringkasan
     */
    public function restore(string $zipPath, Profile $profile, string $filename = ''): array
    {
        $parsed = $this->inspect($zipPath, $profile);
        $data = $parsed['data'];
        $disk = Storage::disk(AttachmentService::DISK);
        $oldPaths = DB::table('attachments')->where('profile_id', $profile->id)->pluck('file_path')->all();
        $newPaths = [];
        $zip = $this->open($zipPath);

        try {
            foreach ($parsed['files'] as $path => $sha) {
                if ($disk->exists($path)) {
                    if (hash_equals($sha, $this->hashStream($disk->readStream($path)))) {
                        continue; // sudah ada & identik (umum saat memulihkan ke server yang sama)
                    }

                    throw new BackupRestoreException("File {$path} sudah ada di server dengan isi berbeda. Pemulihan dibatalkan; data tidak diubah.");
                }

                $stream = $zip->getStream('files/'.$path);
                if (! $stream) {
                    throw new BackupRestoreException("File {$path} tidak dapat dibaca dari ZIP.");
                }

                $disk->writeStream($path, $stream);
                is_resource($stream) && fclose($stream);
                $newPaths[] = $path;
            }

            DB::transaction(fn () => $this->replaceData($profile, $data));
        } catch (Throwable $e) {
            $disk->delete($newPaths); // DB sudah rollback; buang file yang baru kita tulis

            throw $e;
        } finally {
            $zip->close();
        }

        $keep = array_column($data['attachments'], 'file_path');
        $disk->delete(array_values(array_diff($oldPaths, $keep)));

        $summary = $parsed['summary'];
        AuditLog::record(
            'restore', null,
            'Data dipulihkan dari backup'.($summary['created_at'] ? ' tanggal '.substr((string) $summary['created_at'], 0, 10) : '').($filename !== '' ? " ({$filename})" : ''),
            ['baris' => array_sum($summary['backup']), 'file' => $summary['files'], 'file_hilang' => $summary['files_missing']],
            $profile->id
        );

        return $summary;
    }

    /** @return array<string, int> jumlah baris data profil saat ini (untuk perbandingan di pratinjau) */
    public function currentCounts(Profile $profile): array
    {
        $disbursements = DB::table('funding_disbursements')->where('profile_id', $profile->id)->select('id');
        $counts = [];

        foreach (self::PROFILE_TABLES as $table) {
            $counts[$table] = DB::table($table)->where('profile_id', $profile->id)->count();
        }
        $counts['monthly_allocations'] = DB::table('monthly_allocations')->whereIn('disbursement_id', $disbursements)->count();
        $counts['transaction_items'] = DB::table('transaction_items')
            ->whereIn('transaction_id', DB::table('transactions')->where('profile_id', $profile->id)->select('id'))->count();

        return $counts;
    }

    // ───────────────────────── validasi ─────────────────────────

    private function open(string $path): ZipArchive
    {
        if (! $this->available()) {
            throw new BackupRestoreException('Ekstensi PHP zip belum terpasang di server.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new BackupRestoreException('File bukan ZIP yang valid.');
        }

        return $zip;
    }

    /** @return array<mixed> */
    private function jsonEntry(ZipArchive $zip, string $name): array
    {
        $raw = $zip->getFromName($name);

        if ($raw === false) {
            throw new BackupRestoreException("Entri {$name} tidak ditemukan; ini bukan backup SoBiHub yang utuh.");
        }

        try {
            $value = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new BackupRestoreException("Isi {$name} rusak (JSON tidak valid).");
        }

        if (! is_array($value)) {
            throw new BackupRestoreException("Isi {$name} tidak valid.");
        }

        return $value;
    }

    private function guardSize(ZipArchive $zip): void
    {
        $limit = (int) config('sobihub.restore.max_uncompressed_mb', 1024) * 1048576;
        $total = 0;

        if ($zip->numFiles > 50000) {
            throw new BackupRestoreException('ZIP berisi terlalu banyak entri.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += (int) ($zip->statIndex($i)['size'] ?? 0);

            if ($total > $limit) {
                throw new BackupRestoreException('Isi ZIP setelah diekstrak terlalu besar.');
            }
        }
    }

    private function validateRows(array $data): void
    {
        $ids = [];

        foreach (['funding_disbursements', 'monthly_allocations', 'transactions', 'academic_records', 'activities', 'attachments', 'reports'] as $table) {
            foreach ($data[$table] as $row) {
                $id = $row['id'] ?? null;

                if (! is_int($id) || $id < 1 || isset($ids[$table][$id])) {
                    throw new BackupRestoreException("Data {$table} tidak valid (id kosong atau ganda).");
                }

                $ids[$table][$id] = true;
            }
        }

        foreach ($data['expense_categories'] as $row) {
            if (! is_int($row['id'] ?? null) || ! is_string($row['name'] ?? null) || $row['name'] === '') {
                throw new BackupRestoreException('Data expense_categories tidak valid.');
            }

            $ids['expense_categories'][$row['id']] = true;
        }

        foreach ($data['monthly_allocations'] as $row) {
            if (! isset($ids['funding_disbursements'][$row['disbursement_id'] ?? 0])) {
                throw new BackupRestoreException('Alokasi bulanan merujuk dana masuk yang tidak ada di backup.');
            }
        }

        foreach ($data['transactions'] as $row) {
            if (! isset($ids['expense_categories'][$row['category_id'] ?? 0])) {
                throw new BackupRestoreException('Pengeluaran merujuk kategori yang tidak ada di backup.');
            }
        }

        foreach ($data['transaction_items'] as $row) {
            $id = $row['id'] ?? null;

            if (! is_int($id) || $id < 1 || isset($ids['transaction_items'][$id])) {
                throw new BackupRestoreException('Data transaction_items tidak valid (id kosong atau ganda).');
            }

            $ids['transaction_items'][$id] = true;

            if (! isset($ids['transactions'][$row['transaction_id'] ?? 0])) {
                throw new BackupRestoreException('Rincian belanja merujuk pengeluaran yang tidak ada di backup.');
            }

            $category = $row['category_id'] ?? null;
            if ($category !== null && ! isset($ids['expense_categories'][$category])) {
                throw new BackupRestoreException('Rincian belanja merujuk kategori yang tidak ada di backup.');
            }

            if (! is_string($row['name'] ?? null) || $row['name'] === '' || ! is_numeric($row['quantity'] ?? null)
                || ! is_numeric($row['unit_price'] ?? null) || ! is_numeric($row['line_total'] ?? null)) {
                throw new BackupRestoreException('Ada rincian belanja dengan isi tidak valid.');
            }
        }

        foreach ($data['attachments'] as $row) {
            $type = $row['attachable_type'] ?? null;
            $table = is_string($type) ? (self::OWNERS[$type] ?? null) : null;

            if ($table === null || ! isset($ids[$table][$row['attachable_id'] ?? 0])) {
                throw new BackupRestoreException('Ada lampiran dengan pemilik tidak dikenal atau tidak ada di backup.');
            }

            if (DocSlot::tryFrom((string) ($row['doc_slot'] ?? '')) === null) {
                throw new BackupRestoreException('Ada lampiran dengan jenis dokumen tidak dikenal.');
            }

            if (! in_array($row['mime_type'] ?? null, self::MIMES, true)) {
                throw new BackupRestoreException('Ada lampiran dengan tipe file yang tidak diizinkan (hanya PDF, JPG, PNG, WebP).');
            }

            $path = $row['file_path'] ?? null;

            if (! is_string($path)
                || ! preg_match('#^attachments/[A-Za-z0-9_-]+/[A-Za-z0-9_-]+\.([A-Za-z0-9]{1,5})$#', $path, $m)
                || ! in_array(strtolower($m[1]), self::EXTENSIONS, true)) {
                throw new BackupRestoreException('Ada lampiran dengan path file tidak valid.');
            }
        }
    }

    /** Tolak bila id baris backup sudah dipakai profil lain (id dipertahankan, D-40). */
    private function guardCollisions(array $data, Profile $profile): void
    {
        foreach (self::PROFILE_TABLES as $table) {
            foreach (array_chunk(array_column($data[$table], 'id'), 500) as $chunk) {
                if (DB::table($table)->whereIn('id', $chunk)->where('profile_id', '!=', $profile->id)->exists()) {
                    throw $this->collision($table);
                }
            }
        }

        $ownTransactions = DB::table('transactions')->where('profile_id', $profile->id)->select('id');

        foreach (array_chunk(array_column($data['transaction_items'], 'id'), 500) as $chunk) {
            if (DB::table('transaction_items')->whereIn('id', $chunk)->whereNotIn('transaction_id', $ownTransactions)->exists()) {
                throw $this->collision('transaction_items');
            }
        }

        $own = DB::table('funding_disbursements')->where('profile_id', $profile->id)->select('id');

        foreach (array_chunk(array_column($data['monthly_allocations'], 'id'), 500) as $chunk) {
            if (DB::table('monthly_allocations')->whereIn('id', $chunk)->whereNotIn('disbursement_id', $own)->exists()) {
                throw $this->collision('monthly_allocations');
            }
        }
    }

    private function collision(string $table): BackupRestoreException
    {
        return new BackupRestoreException(
            "Backup memakai id {$table} yang sudah dipakai data profil lain di server ini. Pulihkan hanya ke server/database asal backup."
        );
    }

    /**
     * Verifikasi setiap file di ZIP terhadap checksums.sha256.
     *
     * @return array<string, string> path relatif => sha256 (hanya file yang ada di ZIP)
     */
    private function verifyFiles(ZipArchive $zip, array $attachments): array
    {
        $sums = [];

        foreach (preg_split('/\R/', (string) $zip->getFromName('checksums.sha256')) as $line) {
            if (preg_match('/^([0-9a-f]{64})  (.+)$/', trim($line), $m)) {
                $sums[$m[2]] = $m[1];
            }
        }

        $present = [];

        foreach ($attachments as $row) {
            $path = $row['file_path'];
            $entry = 'files/'.$path;

            if (isset($present[$path]) || $zip->locateName($entry) === false) {
                continue;
            }

            if (! isset($sums[$entry])) {
                throw new BackupRestoreException("File {$path} tidak punya checksum di backup; backup dianggap tidak utuh.");
            }

            $stream = $zip->getStream($entry);
            if (! $stream) {
                throw new BackupRestoreException("File {$path} tidak dapat dibaca dari ZIP.");
            }

            if (! hash_equals($sums[$entry], $this->hashStream($stream))) {
                throw new BackupRestoreException("File {$path} rusak: isinya tidak cocok dengan checksum. Pemulihan dibatalkan.");
            }

            $present[$path] = $sums[$entry];
        }

        return $present;
    }

    private function attachmentsWithFiles(array $attachments, array $files): int
    {
        return count(array_filter($attachments, fn ($r) => isset($files[$r['file_path']])));
    }

    private function counts(array $data): array
    {
        return array_map('count', array_intersect_key($data, array_flip(array_merge(self::PROFILE_TABLES, ['monthly_allocations', 'transaction_items']))));
    }

    private function hashStream($stream): string
    {
        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }

    // ───────────────────────── penulisan ─────────────────────────

    private function replaceData(Profile $profile, array $data): void
    {
        $pid = $profile->id;
        $disbursements = DB::table('funding_disbursements')->where('profile_id', $pid)->select('id');

        // hapus (query builder: tidak memicu log per-baris, D-32); lampiran lebih dulu karena merujuk pemilik
        DB::table('attachments')->where('profile_id', $pid)->delete();
        DB::table('transaction_items')
            ->whereIn('transaction_id', DB::table('transactions')->where('profile_id', $pid)->select('id'))->delete();
        DB::table('monthly_allocations')->whereIn('disbursement_id', $disbursements)->delete();

        foreach (['transactions', 'funding_disbursements', 'academic_records', 'activities', 'reports'] as $table) {
            DB::table($table)->where('profile_id', $pid)->delete();
        }

        $own = $data['profiles'][0];
        $update = $this->columns('profiles', $own, ['id', 'user_id', 'nim', 'created_at', 'updated_at']);
        $update['updated_at'] = now();
        DB::table('profiles')->where('id', $pid)->update($update);

        $categoryMap = $this->categoryMap($data['expense_categories']);

        foreach ($data['transactions'] as $i => $row) {
            $data['transactions'][$i]['category_id'] = $categoryMap[$row['category_id']];
        }

        $this->insert('funding_disbursements', $data['funding_disbursements'], $pid);
        $this->insert('monthly_allocations', $data['monthly_allocations'], null);
        $this->insert('transactions', $data['transactions'], $pid);

        foreach ($data['transaction_items'] as $i => $row) {
            if (($row['category_id'] ?? null) !== null) {
                $data['transaction_items'][$i]['category_id'] = $categoryMap[$row['category_id']];
            }
        }
        $this->insert('transaction_items', $data['transaction_items'], null);
        $this->insert('academic_records', $data['academic_records'], $pid);
        $this->insert('activities', $data['activities'], $pid);
        $this->insert('attachments', $data['attachments'], $pid);
        $this->insert('reports', $data['reports'], $pid);
    }

    /** id kategori backup => id kategori di DB ini (dicocokkan lewat nama; yang belum ada dibuat). */
    private function categoryMap(array $categories): array
    {
        $existing = DB::table('expense_categories')->pluck('id', 'name')->all();
        $map = [];

        foreach ($categories as $row) {
            $id = $existing[$row['name']] ?? DB::table('expense_categories')->insertGetId(
                $this->columns('expense_categories', $row, ['id'])
            );

            $existing[$row['name']] = $id;
            $map[$row['id']] = $id;
        }

        return $map;
    }

    private function insert(string $table, array $rows, ?int $profileId): void
    {
        foreach ($rows as $row) {
            $values = $this->columns($table, $row, []);

            if ($profileId !== null) {
                $values['profile_id'] = $profileId; // id profil bisa berbeda antar server
            }

            DB::table($table)->insert($values);
        }
    }

    /** Hanya kolom yang ada di skema saat ini; nilai array (JSON) di-encode. */
    private function columns(string $table, array $row, array $exclude): array
    {
        static $schema = [];
        $schema[$table] ??= array_flip(Schema::getColumnListing($table));
        $out = [];

        foreach ($row as $column => $value) {
            if (isset($schema[$table][$column]) && ! in_array($column, $exclude, true)) {
                $out[$column] = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
            }
        }

        return $out;
    }
}
