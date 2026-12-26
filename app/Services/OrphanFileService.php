<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Pemeriksa file yatim (Fase 3b-5). Hanya MEMBACA kecuali deleteFiles(), dan deleteFiles() hanya
 * menyentuh file di bawah attachments/ yang tidak dirujuk baris attachments mana pun.
 */
class OrphanFileService
{
    public const DISK = 'local';

    public const ROOT = 'attachments';

    /**
     * @return array{
     *   files: array<int, array{path: string, size: int, age_minutes: int}>,
     *   skipped_recent: int,
     *   missing: array<int, array{id: int, path: string}>,
     *   rows: array<int, array{id: int, path: string, type: string}>
     * }
     *   files = file di disk tanpa baris DB (cukup tua); skipped_recent = file tanpa baris tetapi baru
     *   (mungkin unggahan/pemulihan yang sedang berjalan); missing = baris DB tanpa file fisik;
     *   rows = baris lampiran yang induknya sudah tidak ada.
     */
    public function scan(int $minAgeMinutes = 60): array
    {
        $disk = Storage::disk(self::DISK);
        $known = Attachment::query()->pluck('file_path')->flip()->all();

        $files = [];
        $recent = 0;

        foreach ($disk->allFiles(self::ROOT) as $path) {
            if (isset($known[$path])) {
                continue;
            }

            $age = (int) floor((time() - $disk->lastModified($path)) / 60);

            if ($age < $minAgeMinutes) {
                $recent++;

                continue;
            }

            $files[] = ['path' => $path, 'size' => (int) $disk->size($path), 'age_minutes' => $age];
        }

        $missing = [];
        $rows = [];

        Attachment::query()
            ->select(['id', 'attachable_type', 'attachable_id', 'file_path'])
            ->orderBy('id')
            ->chunkById(500, function ($chunk) use ($disk, &$missing, &$rows) {
                foreach ($chunk as $a) {
                    if (! $disk->exists($a->file_path)) {
                        $missing[] = ['id' => $a->id, 'path' => $a->file_path];
                    }
                }

                foreach ($chunk->groupBy('attachable_type') as $type => $items) {
                    $existing = $this->existingIds((string) $type, $items->pluck('attachable_id')->all());

                    foreach ($items as $a) {
                        if (! isset($existing[$a->attachable_id])) {
                            $rows[] = ['id' => $a->id, 'path' => $a->file_path, 'type' => (string) $type];
                        }
                    }
                }
            });

        return ['files' => $files, 'skipped_recent' => $recent, 'missing' => $missing, 'rows' => $rows];
    }

    /**
     * Hapus file yatim. Jalur di luar attachments/ atau yang mengandung ".." ditolak.
     *
     * @param  string[]  $paths
     */
    public function deleteFiles(array $paths): int
    {
        $disk = Storage::disk(self::DISK);
        $deleted = 0;

        foreach ($paths as $path) {
            if (! str_starts_with($path, self::ROOT.'/') || str_contains($path, '..')) {
                continue;
            }

            if ($disk->delete($path)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /** @return array<int|string, int> id induk yang masih ada (sebagai kunci). Kelas tak dikenal = tidak ada. */
    private function existingIds(string $type, array $ids): array
    {
        if (! class_exists($type) || ! is_subclass_of($type, Model::class)) {
            return [];
        }

        $key = (new $type)->getKeyName();

        return $type::query()->withoutGlobalScopes()->whereIn($key, $ids)->pluck($key)->flip()->all();
    }
}
