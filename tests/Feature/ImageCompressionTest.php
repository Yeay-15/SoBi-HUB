<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Services\ImageCompressor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class ImageCompressionTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd') || ! class_exists(ImageManager::class)) {
            $this->markTestSkipped('ext-gd / intervention/image tidak tersedia.');
        }

        $this->withoutVite();
        Storage::fake('local');
    }

    private function upload(UploadedFile $file): Attachment
    {
        [$user] = $this->awardee();
        $category = $this->category();

        $this->actingAs($user)->post(route('transactions.store'), [
            'tx_date' => '2026-12-05', 'amount' => '25000', 'pocket' => 'living',
            'category_id' => $category->id, 'payment_method' => 'qris',
            'description' => 'Uji kompresi', 'receipts' => [$file],
        ])->assertSessionHasNoErrors();

        return Attachment::query()->latest('id')->firstOrFail();
    }

    /** @return array{0: int, 1: int, 2: string} lebar, tinggi, isi file */
    private function stored(Attachment $a): array
    {
        $contents = Storage::disk('local')->get($a->file_path);
        [$w, $h] = getimagesizefromstring($contents);

        return [$w, $h, $contents];
    }

    public function test_large_jpeg_is_downscaled_and_metadata_matches_stored_file(): void
    {
        $a = $this->upload(UploadedFile::fake()->image('struk.jpg', 3000, 2000));
        [$w, $h, $contents] = $this->stored($a);

        $this->assertSame(2000, $w);
        $this->assertSame(1333, $h);
        $this->assertSame('image/jpeg', $a->mime_type);
        $this->assertSame(strlen($contents), (int) $a->size_bytes);
        $this->assertStringEndsWith('.jpg', $a->file_path);
        $this->assertSame('struk.jpg', $a->original_name);
    }

    public function test_large_png_is_downscaled_and_stays_png(): void
    {
        $a = $this->upload(UploadedFile::fake()->image('ss.png', 2400, 1200));
        [$w, $h] = $this->stored($a);

        $this->assertSame(2000, $w);
        $this->assertSame(1000, $h);
        $this->assertSame('image/png', $a->mime_type);
    }

    public function test_large_webp_is_downscaled_and_stays_webp(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD tanpa dukungan WebP.');
        }

        $a = $this->upload(UploadedFile::fake()->image('foto.webp', 2600, 1300));
        [$w, $h] = $this->stored($a);

        $this->assertSame(2000, $w);
        $this->assertSame(1000, $h);
        $this->assertSame('image/webp', $a->mime_type);
    }

    public function test_small_image_is_never_upscaled(): void
    {
        $a = $this->upload(UploadedFile::fake()->image('kecil.jpg', 300, 200));
        [$w, $h, $contents] = $this->stored($a);

        $this->assertSame([300, 200], [$w, $h]);
        $this->assertSame(strlen($contents), (int) $a->size_bytes);
    }

    public function test_pdf_is_stored_untouched(): void
    {
        $pdf = "%PDF-1.4\n% uji\n";
        $a = $this->upload(UploadedFile::fake()->createWithContent('struk.pdf', $pdf));

        $this->assertSame('application/pdf', $a->mime_type);
        $this->assertSame($pdf, Storage::disk('local')->get($a->file_path));
    }

    public function test_compression_can_be_disabled_by_config(): void
    {
        config(['sobihub.image.enabled' => false]);

        $a = $this->upload(UploadedFile::fake()->image('besar.jpg', 3000, 2000));
        [$w, $h] = $this->stored($a);

        $this->assertSame([3000, 2000], [$w, $h]);
    }

    public function test_max_edge_is_configurable(): void
    {
        config(['sobihub.image.max_edge' => 800]);

        $a = $this->upload(UploadedFile::fake()->image('besar.jpg', 3000, 2000));
        [$w, $h] = $this->stored($a);

        $this->assertSame(800, $w);
        $this->assertSame(533, $h);
    }

    public function test_compressor_ignores_files_that_are_not_images(): void
    {
        $fake = UploadedFile::fake()->createWithContent('rusak.jpg', 'ini bukan gambar');

        $this->assertNull(app(ImageCompressor::class)->compress($fake));
    }
}
