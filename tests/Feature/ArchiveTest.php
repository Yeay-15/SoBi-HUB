<?php

namespace Tests\Feature;

use App\Models\Attachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function attach($owner, int $profileId, string $slot, string $name): Attachment
    {
        Storage::disk('local')->put("attachments/test/{$name}", 'x');

        return $owner->attachments()->create([
            'profile_id' => $profileId, 'doc_slot' => $slot, 'file_path' => "attachments/test/{$name}",
            'original_name' => $name, 'mime_type' => str_ends_with($name, '.pdf') ? 'application/pdf' : 'image/jpeg', 'size_bytes' => 1,
        ]);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('archive.index'))->assertRedirect(route('login'));
    }

    public function test_explorer_indexes_all_modules_without_duplicating_files(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '30000.00', '2026-12-05');
        $funding = $this->disbursement($p, 'living', '12000000.00', '2026-12-01');
        $record = $p->academicRecords()->create(['semester_no' => 3, 'academic_year' => '2026/2027', 'status' => 'aktif']);
        $activity = $p->activities()->create([
            'type' => 'volunteer', 'title' => 'Tanam Mangrove', 'start_date' => '2026-12-12', 'progress_status' => 'selesai',
        ]);

        $this->attach($tx, $p->id, 'receipt', 'struk-warung.jpg');
        $this->attach($funding, $p->id, 'funding_proof', 'sk-penerima.pdf');
        $this->attach($record, $p->id, 'krs', 'krs-smt3.pdf');           // semester ganjil 2026/2027 => Sep 2026
        $this->attach($activity, $p->id, 'photo', 'mangrove.jpg');

        // Single storage reference: 4 file fisik = 4 baris attachments, tidak ada salinan
        $this->assertSame(4, Attachment::count());
        $this->assertCount(4, Storage::disk('local')->allFiles());

        $this->actingAs($user)->get(route('archive.index'))->assertOk()->assertSee('2026')->assertSee('4 file');

        $dec = ['year' => 2026, 'month' => 12];
        $this->actingAs($user)->get(route('archive.index', $dec + ['folder' => 'keuangan']))->assertOk()
            ->assertSee('struk-warung.jpg')->assertDontSee('mangrove.jpg');
        $this->actingAs($user)->get(route('archive.index', $dec + ['folder' => 'resmi']))->assertSee('sk-penerima.pdf');
        $this->actingAs($user)->get(route('archive.index', $dec + ['folder' => 'kegiatan']))->assertSee('mangrove.jpg');
        $this->actingAs($user)->get(route('archive.index', ['year' => 2026, 'month' => 9, 'folder' => 'akademik']))->assertSee('krs-smt3.pdf');
    }

    public function test_grid_view_and_isolation_between_users(): void
    {
        [$user, $p] = $this->awardee();
        [, $other] = $this->awardee();
        $mine = $this->expense($p, 'living', '10000.00', '2026-12-05');
        $theirs = $this->expense($other, 'living', '20000.00', '2026-12-05');
        $this->attach($mine, $p->id, 'receipt', 'punya-saya.jpg');
        $this->attach($theirs, $other->id, 'receipt', 'punya-orang.jpg');

        $this->actingAs($user)->get(route('archive.index', ['year' => 2026, 'month' => 12, 'folder' => 'keuangan', 'view' => 'grid']))
            ->assertOk()->assertSee('punya-saya.jpg')->assertDontSee('punya-orang.jpg');
    }

    public function test_invalid_folder_is_rejected(): void
    {
        [$user] = $this->awardee();

        $this->actingAs($user)->get(route('archive.index', ['year' => 2026, 'month' => 12, 'folder' => 'bogus']))
            ->assertSessionHasErrors('folder');
    }
}
