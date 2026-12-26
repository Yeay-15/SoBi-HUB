<?php

namespace Tests\Feature;

use App\Http\Controllers\ArchiveController;
use App\Models\Attachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class ArchiveSearchTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function receipt($tx, int $profileId, string $name, ?string $caption = null): Attachment
    {
        Storage::disk('local')->put("attachments/test/{$name}", 'x');

        return $tx->attachments()->create([
            'profile_id' => $profileId, 'doc_slot' => 'receipt', 'file_path' => "attachments/test/{$name}",
            'original_name' => $name, 'mime_type' => 'image/jpeg', 'size_bytes' => 1, 'caption' => $caption,
        ]);
    }

    public function test_search_matches_name_caption_and_source_ignoring_case_across_all_folders(): void
    {
        [$user, $p] = $this->awardee();
        $nov = $this->expense($p, 'living', '10000.00', '2026-11-05');
        $dec = $this->expense($p, 'living', '10000.00', '2026-12-05');
        $this->receipt($nov, $p->id, 'Nota-Indomaret.jpg');
        $this->receipt($dec, $p->id, 'foto1.jpg', 'Belanja Mingguan');
        $this->receipt($dec, $p->id, 'lain.jpg');

        $byName = $this->actingAs($user)->get(route('archive.index', ['q' => 'indomaret']));
        $byName->assertOk()->assertSee('Nota-Indomaret.jpg')->assertDontSee('foto1.jpg')->assertSee('1-1 dari 1 file');

        $this->actingAs($user)->get(route('archive.index', ['q' => 'MINGGUAN']))
            ->assertOk()->assertSee('foto1.jpg')->assertDontSee('Nota-Indomaret.jpg');

        // sumber = deskripsi transaksi ("Uji living"): kedua bulan ikut muncul
        $this->actingAs($user)->get(route('archive.index', ['q' => 'uji living']))
            ->assertOk()->assertSee('3 dari 3 file', false)->assertSee('Nota-Indomaret.jpg')->assertSee('lain.jpg');
    }

    public function test_search_is_isolated_per_user_and_reports_no_results(): void
    {
        [$user, $p] = $this->awardee();
        [, $other] = $this->awardee();
        $this->receipt($this->expense($other, 'living', '10000.00'), $other->id, 'rahasia-orang-lain.jpg');
        $this->receipt($this->expense($p, 'living', '10000.00'), $p->id, 'milik-saya.jpg');

        $this->actingAs($user)->get(route('archive.index', ['q' => 'rahasia']))
            ->assertOk()->assertDontSee('rahasia-orang-lain.jpg')->assertSee('Tidak ada dokumen yang cocok');
    }

    public function test_search_term_is_validated_and_empty_term_shows_the_normal_explorer(): void
    {
        [$user] = $this->awardee();

        $this->actingAs($user)->get(route('archive.index', ['q' => 'a']))->assertSessionHasErrors('q');
        $this->actingAs($user)->get(route('archive.index', ['q' => str_repeat('a', 101)]))->assertSessionHasErrors('q');

        $this->actingAs($user)->get(route('archive.index', ['q' => '  ']))->assertOk()->assertSee('Belum ada dokumen');
    }

    public function test_search_results_are_paginated_keep_the_term_and_support_grid(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '10000.00');
        $total = ArchiveController::PER_PAGE + 2;
        for ($i = 1; $i <= $total; $i++) {
            $this->receipt($tx, $p->id, sprintf('struk-%02d.jpg', $i));
        }

        $r = $this->actingAs($user)->get(route('archive.index', ['q' => 'struk', 'view' => 'grid']));
        $r->assertOk()->assertSee("1-24 dari {$total} file");
        $html = html_entity_decode($r->getContent());
        $this->assertStringContainsString('q=struk', $html);
        $this->assertStringContainsString('page=2', $html);
        $this->assertSame(ArchiveController::PER_PAGE, substr_count($html, "\$dispatch('open-preview'"));

        $this->actingAs($user)->get(route('archive.index', ['q' => 'struk', 'page' => 2]))
            ->assertOk()->assertSee("25-{$total} dari {$total} file");
    }
}
