<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Kompresi gambar sisi server (PRD Modul 1). Format dipertahankan (JPG tetap JPG, dst.) agar
 * mime/ekstensi, pratinjau lightbox, dan penyisipan ke PDF laporan tidak berubah.
 * Semua kegagalan bersifat "diam": mengembalikan null sehingga file asli disimpan apa adanya.
 */
class ImageCompressor
{
    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Di atas ini decode GD berisiko menghabiskan memori PHP; biarkan file asli. */
    private const MAX_PIXELS = 50_000_000;

    public function available(): bool
    {
        return (bool) config('sobihub.image.enabled', true)
            && extension_loaded('gd')
            && class_exists(ImageManager::class);
    }

    /**
     * @return array{contents: string, mime: string}|null null = simpan file asli
     */
    public function compress(UploadedFile $file): ?array
    {
        if (! $this->available()) {
            return null;
        }

        $mime = (string) $file->getMimeType();
        $path = $file->getRealPath();

        if (! in_array($mime, self::MIMES, true) || ! $path) {
            return null;
        }

        $info = @getimagesize($path);

        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $maxEdge = max(200, (int) config('sobihub.image.max_edge', 2000));
        $quality = min(95, max(40, (int) config('sobihub.image.quality', 82)));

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

            $resized = $image->width() > $maxEdge || $image->height() > $maxEdge;

            if ($resized) {
                $image = $image->scaleDown($maxEdge, $maxEdge);
            }

            $encoder = match ($mime) {
                'image/jpeg' => new JpegEncoder(quality: $quality),
                'image/webp' => new WebpEncoder(quality: $quality),
                default => new PngEncoder,
            };

            $bytes = (string) $image->encode($encoder);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        if ($bytes === '' || (! $resized && strlen($bytes) >= (int) $file->getSize())) {
            return null;
        }

        return ['contents' => $bytes, 'mime' => $mime];
    }
}
