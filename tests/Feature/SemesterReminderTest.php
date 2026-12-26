<?php

namespace Tests\Feature;

use App\Services\DashboardProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class SemesterReminderTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** Semester 5 (2026/2027) berpatokan September 2026; semester 4 (2025/2026) Februari 2026. */
    private function record($p, int $no = 5, string $year = '2026/2027', bool $transition = true, string $status = 'aktif')
    {
        return $p->academicRecords()->create([
            'semester_no' => $no, 'academic_year' => $year, 'status' => $status, 'sks' => 20,
            'ips' => '3.50', 'ipk' => '3.50', 'is_transition_month' => $transition,
        ]);
    }

    private function doc($record, string $slot): void
    {
        $record->attachments()->create([
            'profile_id' => $record->profile_id, 'doc_slot' => $slot, 'file_path' => "attachments/test/{$slot}.pdf",
            'original_name' => "{$slot}.pdf", 'mime_type' => 'application/pdf', 'size_bytes' => 1,
        ]);
    }

    private function reminder($p, int $y, int $m): ?array
    {
        return app(DashboardProgressService::class)->semesterReminder($p, Carbon::create($y, $m, 1));
    }

    public function test_no_reminder_outside_semester_reference_months(): void
    {
        [, $p] = $this->awardee();

        $this->assertNull($this->reminder($p, 2026, 12));
        $this->assertNull($this->reminder($p, 2026, 8));
    }

    public function test_missing_semester_then_unflagged_then_missing_documents_then_complete(): void
    {
        [, $p] = $this->awardee();

        $this->assertStringContainsString('awal semester', $this->reminder($p, 2026, 9)['text']);

        $r = $this->record($p, transition: false);
        $this->assertStringContainsString('belum ditandai', $this->reminder($p, 2026, 9)['text']);

        $r->update(['is_transition_month' => true]);
        $this->assertSame('Belum diunggah: KRS & KHS semester 5.', $this->reminder($p, 2026, 9)['text']);

        $this->doc($r, 'krs');
        $this->assertSame('Belum diunggah: KHS semester 5.', $this->reminder($p, 2026, 9)['text']);

        $this->doc($r, 'khs');
        $this->assertNull($this->reminder($p, 2026, 9));
    }

    public function test_even_semester_uses_february_and_other_months_stay_quiet(): void
    {
        [, $p] = $this->awardee();
        $this->record($p, 4, '2025/2026');

        $this->assertNotNull($this->reminder($p, 2026, 2));
        $this->assertStringContainsString('awal semester', $this->reminder($p, 2026, 9)['text']); // Sep 2026 belum punya semester
        $this->assertNull($this->reminder($p, 2026, 3));
    }

    public function test_dashboard_shows_the_reminder_for_the_report_month_being_prepared(): void
    {
        [$user] = $this->awardee();
        $this->travelTo(Carbon::create(2026, 10, 3)); // laporan yang disiapkan = September 2026

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Pengingat pergantian semester')->assertSee('Tambah semester');

        $this->travelTo(Carbon::create(2026, 12, 3)); // laporan November: tidak ada pengingat
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('Pengingat pergantian semester');
    }

    public function test_status_mismatch_is_only_a_hint_and_never_changes_the_profile(): void
    {
        [$user, $p] = $this->awardee(['academic_status' => 'cuti']);
        $this->record($p, 3, '2025/2026', false, 'aktif');

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('berbeda dengan semester ini')->assertSee('Cuti dengan Izin Tertulis');
        $this->assertSame('cuti', $p->fresh()->academic_status);

        $p->update(['academic_status' => 'aktif']);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('berbeda dengan semester ini');
    }
}
