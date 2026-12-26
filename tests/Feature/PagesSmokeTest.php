<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

/**
 * Membuka setiap halaman dengan data nyata agar galat Blade/route/relasi ketahuan.
 * (Test lain memakai withoutVite(); smoke test ini tidak membuktikan build Vite/Alpine.)
 */
class PagesSmokeTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    public function test_every_page_renders_with_data(): void
    {
        $this->withoutVite();
        Storage::fake('local');

        [$user, $p] = $this->awardee();
        $d = $this->disbursement($p, 'living', '12000000.00');
        $tx = $this->expense($p, 'living', '50000.00', '2026-12-05');
        $record = $p->academicRecords()->create(['semester_no' => 3, 'academic_year' => '2025/2026', 'status' => 'aktif', 'ipk' => '3.40']);
        $activity = $p->activities()->create(['type' => 'org', 'title' => 'Panitia', 'start_date' => '2026-12-01', 'progress_status' => 'selesai']);

        foreach ([[$tx, 'receipt'], [$d, 'funding_proof'], [$record, 'krs'], [$activity, 'photo']] as $i => [$owner, $slot]) {
            Storage::disk('local')->put("attachments/t/{$i}.jpg", 'x');
            $owner->attachments()->create([
                'profile_id' => $p->id, 'doc_slot' => $slot, 'file_path' => "attachments/t/{$i}.jpg",
                'original_name' => "f{$i}.jpg", 'mime_type' => 'image/jpeg', 'size_bytes' => 1,
            ]);
        }

        $urls = [
            route('dashboard'), route('funding.index'), route('funding.create'), route('funding.show', $d), route('funding.edit', $d),
            route('transactions.index'), route('transactions.create'), route('transactions.edit', $tx), route('transactions.import'),
            route('academic.index'), route('academic.create'), route('academic.edit', $record),
            route('activities.index'), route('activities.create'), route('activities.edit', $activity),
            route('archive.index'), route('archive.index', ['year' => 2026]), route('archive.index', ['year' => 2026, 'month' => 12]),
            route('archive.index', ['year' => 2026, 'month' => 12, 'folder' => 'keuangan', 'view' => 'grid']),
            route('settings.edit'), route('audit.index'), route('audit.index', ['subject' => 'transaction', 'event' => 'created']),
        ];

        foreach ($urls as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_edit_pages_render_attachment_list_outside_the_main_form(): void
    {
        $this->withoutVite();
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00', '2026-12-05');
        $tx->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'receipt', 'file_path' => 'attachments/t/x.jpg',
            'original_name' => 'x.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1,
        ]);

        $html = $this->actingAs($user)->get(route('transactions.edit', $tx))->assertOk()->getContent();

        // regresi bug form bersarang: tidak boleh ada <form> yang dibuka sebelum </form> utama ditutup
        $this->assertSame(0, preg_match('/<form[^>]*>(?:(?!<\/form>).)*<form/s', $html), 'Ditemukan <form> bersarang');
    }
}
