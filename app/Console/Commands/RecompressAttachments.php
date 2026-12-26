<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Services\AttachmentRecompressor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RecompressAttachments extends Command
{
    protected $signature = 'sobihub:recompress
        {--apply : Terapkan (tanpa opsi ini hanya simulasi; tidak ada file yang diubah)}
        {--min-saving=10 : Hanya olah file yang hemat minimal N persen}
        {--limit=0 : Maksimal jumlah gambar yang diperiksa (0 = semua)}';

    protected $description = 'Kompres ulang lampiran gambar lama dengan aturan yang sama seperti unggahan baru';

    public function handle(AttachmentRecompressor $recompressor): int
    {
        foreach (['min-saving' => 99, 'limit' => PHP_INT_MAX] as $name => $max) {
            $value = $this->option($name);

            if (! ctype_digit((string) $value) || (int) $value > $max) {
                $this->error("--{$name} harus bilangan bulat 0–{$max}.");

                return self::INVALID;
            }
        }

        if (! $recompressor->available()) {
            $this->error('Kompresi tidak tersedia: ext-gd/intervention/image belum ada atau SOBIHUB_IMAGE_COMPRESS=false.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $r = $recompressor->run($apply, (int) $this->option('min-saving'), (int) $this->option('limit'));
        $saved = $r['bytes_before'] - $r['bytes_after'];

        $this->info(sprintf(
            '%s %d gambar; %d %s, hemat %s (%s → %s).',
            $apply ? 'Diperiksa' : 'Simulasi: diperiksa', $r['checked'], count($r['items']),
            $apply ? 'dikompres' : 'bisa dikompres', $this->size($saved), $this->size($r['bytes_before']), $this->size($r['bytes_after'])
        ));

        $shown = array_slice($r['items'], 0, 50);

        if ($shown !== []) {
            $this->table(['ID', 'File', 'Sebelum', 'Sesudah'], array_map(
                fn ($i) => [$i['id'], $i['path'], $this->size($i['before']), $this->size($i['after'])], $shown
            ));

            if (count($r['items']) > count($shown)) {
                $this->line('… dan '.(count($r['items']) - count($shown)).' lainnya.');
            }
        }

        if ($r['failed'] > 0) {
            $this->warn("{$r['failed']} file gagal diproses dan dibiarkan seperti semula (lihat log aplikasi).");
        }

        if (! $apply) {
            if ($r['items'] !== []) {
                $this->line('Ini hanya simulasi. Kompresi bersifat lossy dan tidak bisa dibatalkan: unduh backup dulu, lalu jalankan dengan --apply.');
            }

            return self::SUCCESS;
        }

        foreach (collect($r['items'])->groupBy('profile_id') as $profileId => $items) {
            AuditLog::record(
                'recompress', null, 'Kompres ulang '.count($items).' gambar lampiran',
                ['Gambar' => count($items), 'Hemat' => $this->size($items->sum('before') - $items->sum('after'))], (int) $profileId
            );
        }

        Log::info('sobihub:recompress selesai', ['images' => count($r['items']), 'saved_bytes' => $saved, 'failed' => $r['failed']]);

        return $r['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function size(int $bytes): string
    {
        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1).' MB' : number_format(max(0, $bytes) / 1024, 1).' KB';
    }
}
