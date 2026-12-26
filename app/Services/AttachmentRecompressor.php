<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Kompres ulang lampiran gambar lama (Fase 3b-6) memakai aturan yang sama dengan unggahan baru
 * (ImageCompressor: sisi terpanjang ≤ max_edge, kualitas config, format dipertahankan, EXIF dibuang).
 * Id baris, jalur file, nama asli, dan mime TIDAK berubah (snapshot laporan menyimpan id lampiran, D-30);
 * hanya isi file dan size_bytes. Kompresi bersifat lossy dan tidak bisa dibatalkan.
 */
class AttachmentRecompressor
{
    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private ImageCompressor $compressor) {}

    public function available(): bool
    {
        return $this->compressor->available();
    }

    /**
     * @return array{
     *   checked: int, failed: int, bytes_before: int, bytes_after: int,
     *   items: array<int, array{id: int, profile_id: int, path: string, before: int, after: int}>
     * }
     *   items = file yang dihemat ≥ $minSavingPercent persen (sudah diterapkan bila $apply).
     */
    public function run(bool $apply, int $minSavingPercent = 10, int $limit = 0): array
    {
        $disk = Storage::disk(AttachmentService::DISK);
        $out = ['checked' => 0, 'failed' => 0, 'bytes_before' => 0, 'bytes_after' => 0, 'items' => []];

        Attachment::query()
            ->whereIn('mime_type', self::MIMES)
            ->orderBy('id')
            ->chunkById(100, function ($chunk) use ($disk, $apply, $minSavingPercent, $limit, &$out) {
                foreach ($chunk as $a) {
                    if ($limit > 0 && $out['checked'] >= $limit) {
                        return false;
                    }

                    if (! $disk->exists($a->file_path)) {
                        continue;
                    }

                    $out['checked']++;

                    $abs = $disk->path($a->file_path);
                    $before = (int) filesize($abs);
                    $result = $this->compressor->compress(new UploadedFile($abs, basename($abs), $a->mime_type, null, true));

                    if ($result === null || $result['mime'] !== $a->mime_type || $before <= 0) {
                        continue;
                    }

                    $after = strlen($result['contents']);

                    // Cegah "generation loss": file yang sudah dikompres tidak diolah ulang bila hematnya kecil.
                    if (($before - $after) * 100 < $before * $minSavingPercent) {
                        continue;
                    }

                    if ($apply && ! $this->replace($a, $result['contents'], $before, $after)) {
                        $out['failed']++;

                        continue;
                    }

                    $out['bytes_before'] += $before;
                    $out['bytes_after'] += $after;
                    $out['items'][] = ['id' => $a->id, 'profile_id' => (int) $a->profile_id, 'path' => $a->file_path, 'before' => $before, 'after' => $after];
                }

                return true;
            });

        return $out;
    }

    /** Tulis ke file sementara, ubah size_bytes, lalu timpa file asli; gagal ⇒ semuanya dikembalikan. */
    private function replace(Attachment $a, string $contents, int $before, int $after): bool
    {
        $disk = Storage::disk(AttachmentService::DISK);
        $tmp = $a->file_path.'.recompress-tmp';

        try {
            if (! $disk->put($tmp, $contents)) {
                return false;
            }

            // Query builder: sengaja tidak memicu event model/log per baris.
            DB::table('attachments')->where('id', $a->id)->update(['size_bytes' => $after, 'updated_at' => now()]);

            if (! $disk->move($tmp, $a->file_path)) {
                throw new \RuntimeException('Gagal menimpa file '.$a->file_path);
            }

            return true;
        } catch (Throwable $e) {
            report($e);
            DB::table('attachments')->where('id', $a->id)->update(['size_bytes' => $before]);
            $disk->delete($tmp);

            return false;
        }
    }
}
