<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Pemeriksaan kesiapan lingkungan (`sobihub:doctor`). Hanya membaca; satu-satunya "tulis" adalah
 * file uji kecil yang langsung dihapus di disk privat. Status: ok | warn | fail.
 * Beberapa pemeriksaan lebih keras di produksi (APP_ENV=production).
 */
class DoctorService
{
    public const MIN_UPLOAD_BYTES = 10 * 1048576;

    public const DEFAULT_EMAIL = 'gilang@sobihub.test';

    /** @return array<int, array{key: string, label: string, status: string, detail: string}> */
    public function run(): array
    {
        $prod = config('app.env') === 'production';
        $checks = [];
        $add = function (string $key, string $label, string $status, string $detail = '') use (&$checks) {
            $checks[] = ['key' => $key, 'label' => $label, 'status' => $status, 'detail' => $detail];
        };

        // --- Aplikasi
        $add('app_key', 'APP_KEY', config('app.key') ? 'ok' : 'fail', config('app.key') ? '' : 'Kosong. Jalankan: php artisan key:generate');
        $add('debug', 'APP_DEBUG', ! config('app.debug') ? 'ok' : ($prod ? 'fail' : 'warn'),
            config('app.debug') ? 'Aktif. Matikan (APP_DEBUG=false) di produksi agar galat tidak membocorkan data.' : '');
        $cache = (string) config('cache.default');
        $add('cache', 'CACHE_STORE', $cache !== 'array' ? 'ok' : ($prod ? 'fail' : 'warn'),
            $cache === 'array' ? 'Memakai "array": token pratinjau impor/pemulihan hilang antar request. Pakai database/file/redis.' : "Memakai \"{$cache}\".");

        // --- Basis data
        try {
            DB::connection()->getPdo();
            $add('db', 'Koneksi basis data', 'ok');
            $add('migrated', 'Migrasi', Schema::hasTable('profiles') && Schema::hasTable('attachments') ? 'ok' : 'fail',
                Schema::hasTable('profiles') ? '' : 'Tabel belum ada. Jalankan: php artisan migrate');
        } catch (Throwable $e) {
            $add('db', 'Koneksi basis data', 'fail', $e->getMessage());
        }

        // --- PHP & paket
        foreach (['gd' => 'kompresi gambar & PDF', 'zip' => 'backup & ZIP laporan', 'mbstring' => 'teks', 'fileinfo' => 'deteksi tipe file'] as $ext => $why) {
            $add("ext_$ext", "Ekstensi PHP $ext", extension_loaded($ext) ? 'ok' : 'fail', extension_loaded($ext) ? '' : "Dibutuhkan untuk $why.");
        }
        foreach ([
            'dompdf' => [\Barryvdh\DomPDF\ServiceProvider::class, 'barryvdh/laravel-dompdf (PDF)'],
            'fpdi' => [\setasign\Fpdi\Fpdi::class, 'setasign/fpdi + setasign/fpdf (gabung lampiran PDF)'],
            'spreadsheet' => [\PhpOffice\PhpSpreadsheet\Spreadsheet::class, 'phpoffice/phpspreadsheet (Excel)'],
            'intervention' => [\Intervention\Image\ImageManager::class, 'intervention/image (kompresi & thumbnail)'],
        ] as $key => [$class, $pkg]) {
            $add("pkg_$key", "Paket $pkg", class_exists($class) ? 'ok' : 'warn', class_exists($class) ? '' : 'Belum terpasang; fitur terkait dilewati/dinonaktifkan.');
        }

        // --- Batas unggah
        foreach (['upload_max_filesize', 'post_max_size'] as $ini) {
            $bytes = self::bytes((string) ini_get($ini));
            $add("ini_$ini", $ini, $bytes >= self::MIN_UPLOAD_BYTES ? 'ok' : 'warn',
                ini_get($ini).($bytes >= self::MIN_UPLOAD_BYTES ? '' : ' - kecil untuk foto/ZIP backup (disarankan ≥ 10M; backup besar butuh lebih).'));
        }

        // --- Penyimpanan privat
        $probe = 'doctor/'.bin2hex(random_bytes(6)).'.tmp';
        try {
            $disk = Storage::disk('local');
            $ok = $disk->put($probe, 'ok') && $disk->get($probe) === 'ok';
            $disk->delete($probe);
            $add('storage', 'Disk privat (storage/app) dapat ditulis', $ok ? 'ok' : 'fail');
        } catch (Throwable $e) {
            $add('storage', 'Disk privat (storage/app) dapat ditulis', 'fail', $e->getMessage());
        }

        // --- Aset front-end (tes view memakai withoutVite)
        $add('vite', 'Build Vite (public/build/manifest.json)', is_file(public_path('build/manifest.json')) ? 'ok' : 'warn',
            is_file(public_path('build/manifest.json')) ? '' : 'Belum ada. Jalankan: npm install && npm run build');

        // --- Kredensial bawaan seeder
        try {
            $user = Schema::hasTable('users') ? User::where('email', self::DEFAULT_EMAIL)->first() : null;
            if ($user === null) {
                $add('credentials', 'Kredensial seed bawaan', 'ok');
            } elseif (Hash::check('password', $user->password)) {
                $add('credentials', 'Kredensial seed bawaan', $prod ? 'fail' : 'warn', 'Akun '.self::DEFAULT_EMAIL.' masih berkata sandi "password". Ganti sebelum dipakai nyata.');
            } else {
                $add('credentials', 'Kredensial seed bawaan', 'warn', 'Email bawaan '.self::DEFAULT_EMAIL.' masih dipakai (sandi sudah diganti). Pertimbangkan email sendiri.');
            }
        } catch (Throwable) {
            // basis data bermasalah sudah dilaporkan di atas
        }

        return $checks;
    }

    /** Ubah nilai ini PHP ("2M", "512K", "1G", "-1", "8388608") menjadi byte; -1 = tak terbatas. */
    public static function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $n = (int) $value;

        return match (strtoupper(substr($value, -1))) {
            'G' => $n * 1073741824,
            'M' => $n * 1048576,
            'K' => $n * 1024,
            default => $n,
        };
    }
}
