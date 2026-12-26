<?php

namespace App\Console\Commands;

use App\Services\OrphanFileService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReportOrphanFiles extends Command
{
    protected $signature = 'sobihub:orphans
        {--delete : Hapus file yatim (tanpa opsi ini hanya melaporkan)}
        {--min-age=60 : Abaikan file yang lebih baru dari N menit (unggahan yang sedang berjalan)}';

    protected $description = 'Cari file lampiran tanpa baris di database (yatim), baris tanpa file, dan baris tanpa induk';

    public function handle(OrphanFileService $orphans): int
    {
        $minAge = $this->option('min-age');

        if (! ctype_digit((string) $minAge)) {
            $this->error('--min-age harus bilangan bulat ≥ 0 (menit).');

            return self::INVALID;
        }

        $r = $orphans->scan((int) $minAge);
        $bytes = array_sum(array_column($r['files'], 'size'));

        $this->info(sprintf(
            'File yatim: %d (%s). Dilewati karena baru (< %d menit): %d.',
            count($r['files']), $this->size($bytes), (int) $minAge, $r['skipped_recent']
        ));

        if ($r['files'] !== []) {
            $this->table(['File', 'Ukuran', 'Umur (menit)'], array_map(
                fn ($f) => [$f['path'], $this->size($f['size']), $f['age_minutes']], $r['files']
            ));
        }

        if ($r['missing'] !== []) {
            $this->warn('Baris lampiran tanpa file fisik: '.count($r['missing']).' (tidak diubah; unggah ulang atau hapus lampirannya dari halaman edit).');
            $this->table(['ID lampiran', 'Jalur'], array_map(fn ($m) => [$m['id'], $m['path']], $r['missing']));
        }

        if ($r['rows'] !== []) {
            $this->warn('Baris lampiran tanpa induk: '.count($r['rows']).' (tidak diubah; tidak tampil di Arsip).');
            $this->table(['ID lampiran', 'Tipe induk', 'Jalur'], array_map(fn ($m) => [$m['id'], $m['type'], $m['path']], $r['rows']));
        }

        if (! $this->option('delete')) {
            if ($r['files'] !== []) {
                $this->line('Mode laporan saja. Tambahkan --delete untuk menghapus file yatim di atas.');
            }

            return self::SUCCESS;
        }

        $deleted = $orphans->deleteFiles(array_column($r['files'], 'path'));
        $this->info("Dihapus: {$deleted} file ({$this->size($bytes)}).");
        Log::info('sobihub:orphans menghapus file yatim', ['count' => $deleted, 'bytes' => $bytes]);

        return self::SUCCESS;
    }

    private function size(int $bytes): string
    {
        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1).' MB' : number_format(max(0, $bytes) / 1024, 1).' KB';
    }
}
