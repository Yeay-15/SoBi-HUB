<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class RecompressAttachmentsTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    private $profile;

    private $tx;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd') || ! class_exists(ImageManager::class)) {
            $this->markTestSkipped('ext-gd / intervention/image tidak tersedia.');
        }

        Storage::fake('local');
        [, $this->profile] = $this->awardee();
        $this->tx = $this->expense($this->profile, 'living', '50000.00');
    }

    /** Lampiran "lama": gambar besar yang ditaruh apa adanya (tanpa kompresi). */
    private function seedImage(int $w, int $h, string $name = 'a.jpg'): Attachment
    {
        $fake = UploadedFile::fake()->image($name, $w, $h);

        return $this->seedRaw(file_get_contents($fake->getPathname()), 'attachments/receipts/'.$name, 'image/jpeg');
    }

    private function seedRaw(string $contents, string $path, string $mime): Attachment
    {
        Storage::disk('local')->put($path, $contents);

        return $this->tx->attachments()->create([
            'profile_id' => $this->profile->id, 'doc_slot' => 'receipt', 'file_path' => $path,
            'original_name' => basename($path), 'mime_type' => $mime, 'size_bytes' => strlen($contents),
        ]);
    }

    private function dims(Attachment $a): array
    {
        $info = getimagesizefromstring(Storage::disk('local')->get($a->file_path));

        return [$info[0], $info[1]];
    }

    public function test_dry_run_reports_candidates_and_changes_nothing(): void
    {
        $a = $this->seedImage(3000, 2000);
        $size = $a->size_bytes;

        $this->assertSame(0, Artisan::call('sobihub:recompress'));

        $this->assertStringContainsString('attachments/receipts/a.jpg', Artisan::output());
        $this->assertSame([3000, 2000], $this->dims($a));
        $this->assertSame($size, Attachment::find($a->id)->size_bytes);
        $this->assertSame(0, AuditLog::where('event', 'recompress')->count());
    }

    public function test_apply_downsizes_in_place_keeping_id_path_and_mime(): void
    {
        $a = $this->seedImage(3000, 2000);
        $before = $a->size_bytes;

        $this->assertSame(0, Artisan::call('sobihub:recompress', ['--apply' => true]));

        $fresh = Attachment::find($a->id);
        [$w, $h] = $this->dims($fresh);

        $this->assertSame([2000, 1333], [$w, $h]);
        $this->assertSame($a->file_path, $fresh->file_path);
        $this->assertSame('image/jpeg', $fresh->mime_type);
        $this->assertSame(strlen(Storage::disk('local')->get($fresh->file_path)), (int) $fresh->size_bytes);
        $this->assertLessThan($before, (int) $fresh->size_bytes);
        Storage::disk('local')->assertMissing($a->file_path.'.recompress-tmp');

        $log = AuditLog::where('profile_id', $this->profile->id)->where('event', 'recompress')->first();
        $this->assertNotNull($log);
        $this->assertSame(1, $log->details['Gambar']);
    }

    public function test_second_run_does_not_recompress_again(): void
    {
        $a = $this->seedImage(3000, 2000);

        Artisan::call('sobihub:recompress', ['--apply' => true]);
        $size = Attachment::find($a->id)->size_bytes;
        $bytes = Storage::disk('local')->get($a->file_path);

        Artisan::call('sobihub:recompress', ['--apply' => true]);

        $this->assertSame($size, Attachment::find($a->id)->size_bytes);
        $this->assertSame($bytes, Storage::disk('local')->get($a->file_path));
        $this->assertSame(1, AuditLog::where('event', 'recompress')->count());
    }

    public function test_pdf_and_rows_without_file_are_left_alone(): void
    {
        $pdf = $this->seedRaw('%PDF-1.4 uji', 'attachments/receipts/dok.pdf', 'application/pdf');
        $this->tx->attachments()->create([
            'profile_id' => $this->profile->id, 'doc_slot' => 'receipt', 'file_path' => 'attachments/receipts/hilang.jpg',
            'original_name' => 'hilang.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 100,
        ]);

        $this->assertSame(0, Artisan::call('sobihub:recompress', ['--apply' => true]));

        $this->assertSame('%PDF-1.4 uji', Storage::disk('local')->get($pdf->file_path));
        $this->assertSame(100, (int) Attachment::where('file_path', 'attachments/receipts/hilang.jpg')->value('size_bytes'));
        $this->assertSame(0, AuditLog::where('event', 'recompress')->count());
    }

    public function test_limit_stops_after_the_given_number_of_images(): void
    {
        $first = $this->seedImage(3000, 2000, 'satu.jpg');
        $second = $this->seedImage(3000, 2000, 'dua.jpg');

        Artisan::call('sobihub:recompress', ['--apply' => true, '--limit' => 1]);

        $this->assertSame([2000, 1333], $this->dims($first));
        $this->assertSame([3000, 2000], $this->dims($second));
    }

    public function test_options_are_validated_and_disabled_compression_is_refused(): void
    {
        $a = $this->seedImage(3000, 2000);

        $this->assertNotSame(0, Artisan::call('sobihub:recompress', ['--min-saving' => 'x']));
        $this->assertNotSame(0, Artisan::call('sobihub:recompress', ['--min-saving' => 100]));
        $this->assertNotSame(0, Artisan::call('sobihub:recompress', ['--limit' => '-1']));

        config(['sobihub.image.enabled' => false]);
        $this->assertNotSame(0, Artisan::call('sobihub:recompress', ['--apply' => true]));

        $this->assertSame([3000, 2000], $this->dims($a));
    }
}
