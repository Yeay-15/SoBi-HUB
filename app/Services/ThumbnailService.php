<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Thumbnail untuk grid Explorer Arsip (Fase 3b-8). Dibuat saat diminta dan TIDAK disimpan di disk
 * (tidak ada siklus hidup file tambahan); browser menyimpannya lewat ETag + Cache-Control.
 * Format sumber dipertahankan. Semua kegagalan mengembalikan null ⇒ pemanggil memakai file asli.
 */
class ThumbnailService
{
    public const MAX_EDGE = 360;

    private const QUALITY = 70;

    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    private const MAX_PIXELS = 50_000_000;

    public function available(): bool
    {
        return extension_loaded('gd') && class_exists(ImageManager::class);
    }

    /** @return array{contents: string, mime: string}|null */
    public function make(Attachment $attachment): ?array
    {
        if (! $this->available() || ! in_array($attachment->mime_type, self::MIMES, true)) {
            return null;
        }

        $disk = Storage::disk(AttachmentService::DISK);

        if (! $disk->exists($attachment->file_path)) {
            return null;
        }

        $path = $disk->path($attachment->file_path);
        $info = @getimagesize($path);

        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        try {
            $image = ImageManager::usingDriver(GdDriver::class)->decodePath($path);

            if ($image->isAnimated()) {
                return null;
            }

            try {
                $image = $image->orient();
            } catch (Throwable) {
                // tanpa EXIF / ext-exif: lanjut tanpa koreksi rotasi
            }

            $encoder = match ($attachment->mime_type) {
                'image/jpeg' => new JpegEncoder(quality: self::QUALITY),
                'image/webp' => new WebpEncoder(quality: self::QUALITY),
                default => new PngEncoder,
            };

            $bytes = (string) $image->scaleDown(self::MAX_EDGE, self::MAX_EDGE)->encode($encoder);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return $bytes === '' ? null : ['contents' => $bytes, 'mime' => $attachment->mime_type];
    }
}
