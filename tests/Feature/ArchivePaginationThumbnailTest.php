<?php

namespace Tests\Feature;

use App\Http\Controllers\ArchiveController;
use App\Models\Attachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class ArchivePaginationThumbnailTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    private const DEC = ['year' => 2026, 'month' => 12, 'folder' => 'keuangan'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function receipt($tx, int $profileId, string $name, string $contents = 'x', string $mime = 'image/jpeg'): Attachment
    {
        Storage::disk('local')->put("attachments/test/{$name}", $contents);

        return $tx->attachments()->create([
            'profile_id' => $profileId,
            'doc_slot' => 'receipt',
            'file_path' => "attachments/test/{$name}",
            'original_name' => $name,
            'mime_type' => $mime,
            'size_bytes' => strlen($contents),
        ]);
    }

    private function realJpeg(int $w = 1200, int $h = 800): string
    {
        // Simpan referensi: file sementara dihapus begitu objek fake dibuang.
        $file = UploadedFile::fake()->image('x.jpg', $w, $h);

        return file_get_contents($file->getPathname());
    }

    private function items(string $html): int
    {
        return substr_count($html, "\$dispatch('open-preview'");
    }

    public function test_files_are_paginated_and_the_view_mode_is_kept_across_pages(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '10000.00', '2026-12-05');

        $total = ArchiveController::PER_PAGE + 6;
        for ($i = 1; $i <= $total; $i++) {
            $this->receipt($tx, $p->id, sprintf('doc-%02d.jpg', $i));
        }

        $first = $this->actingAs($user)->get(route('archive.index', self::DEC));
        $first->assertOk()->assertSee("1-24 dari {$total} file");
        $this->assertSame(ArchiveController::PER_PAGE, $this->items($first->getContent()));

        $second = $this->actingAs($user)->get(route('archive.index', self::DEC + ['page' => 2, 'view' => 'grid']));
        $second->assertOk()->assertSee("25-{$total} dari {$total} file");
        $this->assertSame(6, $this->items($second->getContent()));

        $page1 = $this->actingAs($user)->get(route('archive.index', self::DEC + ['view' => 'grid']));
        $this->assertStringContainsString('view=grid', html_entity_decode($page1->getContent()));
        $this->assertStringContainsString('page=2', html_entity_decode($page1->getContent()));
    }

    public function test_page_out_of_range_is_clamped_and_invalid_page_is_rejected(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '10000.00', '2026-12-05');
        $this->receipt($tx, $p->id, 'satu.jpg');

        $res = $this->actingAs($user)->get(route('archive.index', self::DEC + ['page' => 99]));
        $res->assertOk()->assertSee('satu.jpg')->assertSee('1-1 dari 1 file');

        $this->actingAs($user)->get(route('archive.index', self::DEC + ['page' => 0]))->assertSessionHasErrors('page');
    }

    public function test_thumbnail_is_small_private_and_cacheable(): void
    {
        if (! extension_loaded('gd') || ! class_exists(\Intervention\Image\ImageManager::class)) {
            $this->markTestSkipped('ext-gd / intervention/image tidak tersedia.');
        }

        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '10000.00', '2026-12-05');
        $a = $this->receipt($tx, $p->id, 'besar.jpg', $this->realJpeg(1200, 800));

        $res = $this->actingAs($user)->get(route('attachments.thumb', $a));
        $res->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        [$w, $h] = getimagesizefromstring($res->getContent());
        $this->assertSame([360, 240], [$w, $h]);
        $this->assertLessThan($a->size_bytes, strlen($res->getContent()));
        $this->assertStringContainsString('private', (string) $res->headers->get('Cache-Control'));

        $etag = $res->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $this->actingAs($user)->withHeaders(['If-None-Match' => $etag])->get(route('attachments.thumb', $a))->assertStatus(304);
    }

    public function test_thumbnail_is_private_to_owner_and_falls_back_to_the_original_for_non_images(): void
    {
        [$user, $p] = $this->awardee();
        [$intruder] = $this->awardee();
        $tx = $this->expense($p, 'living', '10000.00', '2026-12-05');
        $pdf = $this->receipt($tx, $p->id, 'dok.pdf', '%PDF-1.4 uji', 'application/pdf');

        $this->get(route('attachments.thumb', $pdf))->assertRedirect(route('login'));
        $this->actingAs($intruder)->get(route('attachments.thumb', $pdf))->assertNotFound();
        $this->actingAs($user)->get(route('attachments.thumb', $pdf))->assertRedirect(route('attachments.show', $pdf));
    }

    public function test_grid_uses_thumbnail_urls_and_list_keeps_original_links(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '10000.00', '2026-12-05');
        $a = $this->receipt($tx, $p->id, 'foto.jpg');

        $this->actingAs($user)->get(route('archive.index', self::DEC + ['view' => 'grid']))
            ->assertOk()->assertSee(route('attachments.thumb', $a), false);

        $this->actingAs($user)->get(route('archive.index', self::DEC))
            ->assertOk()->assertDontSee(route('attachments.thumb', $a), false);
    }
}
