<?php

namespace App\Services;

use App\Enums\DocSlot;
use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Penyimpanan file privat (D-04/D-05): disk "local" => storage/app/private, nama UUID,
 * tidak pernah menyentuh public/storage.
 */
class AttachmentService
{
    public const DISK = 'local';

    /** @var string[] file yang sudah ditulis dalam inTransaction() yang sedang berjalan */
    private array $written = [];

    public function __construct(private ImageCompressor $compressor) {}

    /**
     * Jalankan $callback dalam DB::transaction. Jika gagal, file yang sempat ditulis dibersihkan
     * agar tidak ada file yatim di disk.
     */
    public function inTransaction(callable $callback): mixed
    {
        $this->written = [];

        try {
            return DB::transaction($callback);
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($this->written);
            throw $e;
        } finally {
            $this->written = [];
        }
    }

    /**
     * @param  UploadedFile[]  $files
     * @return Attachment[]
     */
    public function store(Model $owner, int $profileId, array $files, DocSlot $slot, string $folder): array
    {
        $saved = [];

        foreach ($files as $file) {
            $saved[] = $this->storeOne($owner, $profileId, $file, $slot, $folder);
        }

        return $saved;
    }

    public function storeOne(
        Model $owner, int $profileId, UploadedFile $file, DocSlot $slot, string $folder,
        ?string $caption = null, bool $hasSobiAttribute = false
    ): Attachment {
        $extension = $file->guessExtension() ?: strtolower($file->getClientOriginalExtension());
        $name = Str::uuid()->toString().'.'.$extension;
        $disk = Storage::disk(self::DISK);

        // Gambar dikompres bila perlu; PDF & file yang tak bisa/perlu dikompres disimpan apa adanya.
        $compressed = $this->compressor->compress($file);

        if ($compressed !== null) {
            $path = "attachments/{$folder}/{$name}";
            $path = $disk->put($path, $compressed['contents']) ? $path : false;
            $mime = $compressed['mime'];
            $size = strlen($compressed['contents']);
        } else {
            $path = $disk->putFileAs("attachments/{$folder}", $file, $name);
            $mime = $file->getMimeType() ?: 'application/octet-stream';
            $size = $file->getSize();
        }

        if ($path === false) {
            throw new \RuntimeException('Gagal menyimpan file ke penyimpanan privat.');
        }

        $this->written[] = $path;

        return $owner->attachments()->create([
            'profile_id' => $profileId,
            'doc_slot' => $slot,
            'file_path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime_type' => $mime,
            'size_bytes' => $size,
            'caption' => $caption !== null && $caption !== '' ? $caption : null,
            'has_sobi_attribute' => $hasSobiAttribute,
        ]);
    }

    /** Hapus record lalu file fisiknya (file dihapus setelah record berhasil dihapus). */
    public function delete(Attachment $attachment): void
    {
        $path = $attachment->file_path;
        $attachment->delete();
        Storage::disk(self::DISK)->delete($path);
    }

    /** Hapus $owner beserta seluruh lampirannya (record dulu dalam transaksi, file fisik sesudahnya). */
    public function destroyOwner(Model $owner): void
    {
        $paths = $owner->attachments()->pluck('file_path')->all();

        DB::transaction(function () use ($owner) {
            $owner->attachments()->delete();
            $owner->delete();
        });

        Storage::disk(self::DISK)->delete($paths);
    }
}
