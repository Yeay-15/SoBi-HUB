<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Services\ReportDeadlineService;
use App\Services\ReportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function monthly(Profile $p, int $year = 2026, int $month = 12): Report
    {
        return $p->reports()->create(['report_type' => 'monthly', 'year' => $year, 'month' => $month]);
    }

    /** Profil + dana + 1 pengeluaran ber-struk + 1 kegiatan ber-foto atribut Sobi pada Des 2026. */
    private function readyScenario(): array
    {
        [$user, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000', '2026-12-01');
        $tx = $this->expense($p, 'living', '50000', '2026-12-05', 'attached');
        $act = $p->activities()->create([
            'type' => 'aksi_sobi', 'title' => 'Tanam Mangrove', 'start_date' => '2026-12-10',
            'progress_status' => 'selesai', 'role' => 'peserta', 'location' => 'Pantai',
        ]);
        $act->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'photo', 'file_path' => 'attachments/activities/x.jpg',
            'original_name' => 'foto.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 10,
            'caption' => 'Foto bersama', 'has_sobi_attribute' => true,
        ]);

        return [$user, $p, $tx, $act];
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }

    public function test_store_validates_and_does_not_duplicate(): void
    {
        [$user, $p] = $this->awardee();

        $this->actingAs($user)->post(route('reports.store'), ['report_type' => 'monthly', 'year' => 2026])->assertSessionHasErrors('month');
        $this->actingAs($user)->post(route('reports.store'), ['report_type' => 'semester', 'year' => 2026, 'semester_no' => 3])->assertSessionHasErrors('semester_no');

        $this->post(route('reports.store'), ['report_type' => 'monthly', 'year' => 2026, 'month' => 12])->assertRedirect();
        $this->post(route('reports.store'), ['report_type' => 'monthly', 'year' => 2026, 'month' => 12])->assertRedirect();
        $this->post(route('reports.store'), ['report_type' => 'annual', 'year' => 2026])->assertRedirect();
        $this->post(route('reports.store'), ['report_type' => 'annual', 'year' => 2026])->assertRedirect();

        $this->assertSame(1, $p->reports()->where('report_type', 'monthly')->count());
        $this->assertSame(1, $p->reports()->where('report_type', 'annual')->count());
        $this->get(route('reports.index'))->assertOk()->assertSee('Laporan Bulanan');
    }

    public function test_period_boundaries(): void
    {
        $r = new Report(['report_type' => 'semester', 'year' => 2026, 'semester_no' => 1]);
        $this->assertSame('2026-09-01', $r->periodStart()->toDateString());
        $this->assertSame('2027-01-31', $r->periodEnd()->toDateString());

        $r = new Report(['report_type' => 'semester', 'year' => 2026, 'semester_no' => 2]);
        $this->assertSame('2027-02-01', $r->periodStart()->toDateString());
        $this->assertSame('2027-08-31', $r->periodEnd()->toDateString());

        $r = new Report(['report_type' => 'monthly', 'year' => 2026, 'month' => 2]);
        $this->assertSame('2026-02-28', $r->periodEnd()->toDateString());
    }

    public function test_show_renders_checklist_preview_and_draft_narrative(): void
    {
        [$user, $p] = $this->readyScenario();
        $report = $this->monthly($p);

        $this->actingAs($user)->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Checklist Kesiapan')
            ->assertSee('Tanam Mangrove')
            ->assertSee('Foto bersama')
            ->assertSee('Rp 50.000')
            ->assertSee('boleh ditandai Siap Submit');
    }

    public function test_pending_receipt_blocks_ready(): void
    {
        [$user, $p] = $this->readyScenario();
        $this->expense($p, 'living', '10000', '2026-12-06', 'pending');
        $report = $this->monthly($p);

        $this->actingAs($user)->post(route('reports.status', $report), ['to' => 'ready'])->assertSessionHasErrors('status');
        $this->assertSame(ReportStatus::Draft, $report->refresh()->status);
    }

    public function test_missing_activity_blocks_ready_and_negative_balance_fails(): void
    {
        [$user, $p] = $this->awardee();
        $this->expense($p, 'living', '50000', '2026-12-05', 'attached'); // tanpa dana masuk ⇒ saldo minus, tanpa kegiatan
        $report = $this->monthly($p);

        $this->actingAs($user)->post(route('reports.status', $report), ['to' => 'ready'])->assertSessionHasErrors('status');
        $this->get(route('reports.show', $report))->assertSee('Saldo tidak minus')->assertSee('Minimal 1 kegiatan')->assertSee('Ada item');
    }

    public function test_semester_report_requires_krs_khs(): void
    {
        [$user, $p] = $this->readyScenario();
        $p->academicRecords()->create([
            'semester_no' => 3, 'academic_year' => '2026/2027', 'status' => 'aktif', 'sks' => 20, 'ips' => 3.5, 'ipk' => 3.6, 'is_transition_month' => true,
        ]);
        $sem = $p->reports()->create(['report_type' => 'semester', 'year' => 2026, 'semester_no' => 1]);

        $this->actingAs($user)->get(route('reports.show', $sem))->assertOk()->assertSee('Belum diunggah: KRS semester 3, KHS semester 3');
        $this->post(route('reports.status', $sem), ['to' => 'ready'])->assertSessionHasErrors('status');

        $rec = $p->academicRecords()->first();
        foreach (['krs', 'khs'] as $slot) {
            $rec->attachments()->create([
                'profile_id' => $p->id, 'doc_slot' => $slot, 'file_path' => "attachments/academic/$slot.pdf",
                'original_name' => "$slot.pdf", 'mime_type' => 'application/pdf', 'size_bytes' => 10,
            ]);
        }
        $this->post(route('reports.status', $sem), ['to' => 'ready'])->assertSessionDoesntHaveErrors()->assertRedirect();
        $this->assertSame(ReportStatus::Ready, $sem->refresh()->status);
    }

    public function test_narrative_edit_and_reset_do_not_touch_source_data(): void
    {
        [$user, $p, $tx] = $this->readyScenario();
        $report = $this->monthly($p);

        $this->actingAs($user)->put(route('reports.update', $report), ['narrative' => ['catatan' => 'Ada kendala sinyal.']])->assertRedirect();
        $this->get(route('reports.show', $report))->assertSee('Ada kendala sinyal.');
        $this->assertSame('Uji living', $tx->refresh()->description);

        $this->delete(route('reports.narrative.reset', $report))->assertRedirect();
        $this->assertNull($report->refresh()->narrative_json);
        $this->get(route('reports.show', $report))->assertDontSee('Ada kendala sinyal.');
    }

    public function test_submit_freezes_snapshot_and_locks_report(): void
    {
        [$user, $p, $tx] = $this->readyScenario();
        $report = $this->monthly($p);

        $this->actingAs($user);
        $this->post(route('reports.status', $report), ['to' => 'submitted'])->assertSessionHasErrors('status'); // draft ⇒ submitted tidak boleh
        $this->post(route('reports.status', $report), ['to' => 'ready'])->assertSessionDoesntHaveErrors();
        $this->post(route('reports.status', $report), ['to' => 'submitted', 'submission_notes' => 'via portal'])->assertSessionDoesntHaveErrors();

        $report->refresh();
        $this->assertSame(ReportStatus::Submitted, $report->status);
        $this->assertNotNull($report->submitted_at);
        $this->assertSame('50000.00', $report->snapshot_json['data']['finance']['living']['total']);

        // data sumber berubah setelah dibekukan ⇒ laporan tetap memakai snapshot
        $tx->update(['amount' => '999999.00']);
        $this->get(route('reports.show', $report))->assertOk()->assertSee('Rp 50.000')->assertDontSee('Rp 999.999');

        // terkunci
        $this->put(route('reports.update', $report), ['narrative' => ['catatan' => 'x']])->assertForbidden();
        $this->delete(route('reports.destroy', $report))->assertForbidden();
        $this->post(route('reports.status', $report), ['to' => 'draft'])->assertSessionHasErrors('status');
    }

    public function test_other_user_gets_404(): void
    {
        [, $p] = $this->awardee();
        $report = $this->monthly($p);
        $intruder = User::factory()->create();
        Profile::create(['user_id' => $intruder->id, 'name' => 'X', 'program_study' => 'S1', 'university' => 'U', 'cohort_year' => 2024]);

        $this->actingAs($intruder)->get(route('reports.show', $report))->assertNotFound();
        $this->post(route('reports.status', $report), ['to' => 'ready'])->assertNotFound();
        $this->get(route('reports.zip', $report))->assertNotFound();
    }

    public function test_copy_text_and_csv_contain_figures(): void
    {
        [, $p] = $this->readyScenario();
        $report = $this->monthly($p);
        $data = app(\App\Services\ReportDataService::class)->build($p, $report);
        $narr = app(\App\Services\ReportNarrativeService::class)->sections($report, $data);
        $export = app(ReportExportService::class);

        $text = $export->copyText($data, $narr);
        $this->assertStringContainsString('LAPORAN BULANAN', $text);
        $this->assertStringContainsString('Rp 50.000', $text);
        $this->assertStringContainsString('Tanam Mangrove', $text);

        $csv = $export->csvFiles($data);
        $this->assertArrayHasKey('00_Rincian_Biaya_Hidup.csv', $csv);
        $this->assertStringContainsString('50000.00', $csv['00_Rincian_Biaya_Hidup.csv']);
    }

    public function test_zip_bundle_contains_report_and_files(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('ext-zip tidak tersedia.');
        }

        Storage::fake('local');
        [$user, $p, $tx] = $this->readyScenario();
        Storage::disk('local')->put('attachments/receipts/r.pdf', '%PDF-1.4 test');
        $tx->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'receipt', 'file_path' => 'attachments/receipts/r.pdf',
            'original_name' => 'struk makan.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 13,
        ]);
        $report = $this->monthly($p);

        $response = $this->actingAs($user)->get(route('reports.zip', $report));
        $response->assertOk();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()) === true);
        $names = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i));
        $this->assertTrue($names->contains('00_Laporan.txt'));
        $this->assertTrue($names->contains(fn ($n) => str_starts_with($n, '01_Struk/2026-12-05_') && str_ends_with($n, 'struk_makan.pdf')));
        $zip->close();
    }

    public function test_deadline_countdown_and_dashboard_card(): void
    {
        [$user, $p] = $this->awardee(['report_due_day' => 5]);
        $service = app(ReportDeadlineService::class);

        $next = $service->next($p, Carbon::parse('2026-12-19'));
        $this->assertSame(11, $next['month']);       // laporan bulan lalu
        $this->assertTrue($next['overdue']);          // jatuh tempo 5 Des, belum submit
        $this->assertSame(-14, $next['days']);

        $p->reports()->create(['report_type' => 'monthly', 'year' => 2026, 'month' => 11, 'status' => 'submitted']);
        $next = $service->next($p, Carbon::parse('2026-12-19'));
        $this->assertSame(12, $next['month']);
        $this->assertFalse($next['overdue']);
        $this->assertSame(17, $next['days']);         // 5 Jan 2027

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Laporan Bulanan');
    }
}
