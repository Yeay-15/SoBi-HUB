<?php

namespace Tests\Feature;

use App\Services\DashboardProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class DashboardProgressTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function record($p, int $semester, ?string $ipk, string $year = '2026/2027')
    {
        return $p->academicRecords()->create([
            'semester_no' => $semester, 'academic_year' => $year, 'status' => 'aktif', 'sks' => 20, 'ips' => $ipk, 'ipk' => $ipk,
        ]);
    }

    private function activity($p, string $type, string $date, string $title = 'Kegiatan uji')
    {
        return $p->activities()->create(['type' => $type, 'title' => $title, 'start_date' => $date, 'progress_status' => 'selesai']);
    }

    public function test_empty_profile_has_no_academic_and_zero_activities(): void
    {
        [$user, $p] = $this->awardee();

        $r = app(DashboardProgressService::class)->progress($p, Carbon::create(2026, 12, 19));
        $this->assertNull($r['academic']);
        $this->assertSame(0, $r['activities']['total']);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Belum ada data semester')->assertSee('Belum ada kegiatan');
    }

    public function test_latest_semester_is_used_with_gpa_status_against_threshold(): void
    {
        [$user, $p] = $this->awardee(['gpa_threshold' => 3.00]);
        $this->record($p, 1, '3.80', '2024/2025');
        $this->record($p, 3, '2.90', '2025/2026');

        $a = app(DashboardProgressService::class)->progress($p)['academic'];
        $this->assertSame('Semester 3 (2025/2026)', $a['label']);
        $this->assertTrue($a['below']);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('IPK 2.90')->assertSee('Di Bawah Standar')->assertSee('di bawah ambang beasiswa');
    }

    public function test_month_counts_only_this_month_and_flag_green_initiatives(): void
    {
        [, $p] = $this->awardee();
        $now = Carbon::create(2026, 12, 19);
        $this->activity($p, 'aksi_sobi', '2026-12-02');
        $this->activity($p, 'org', '2026-12-31');
        $this->activity($p, 'volunteer', '2026-11-30');
        $this->activity($p, 'ccb', '2027-01-01');

        $r = app(DashboardProgressService::class)->progress($p, $now)['activities'];
        $this->assertSame(2, $r['month_count']);
        $this->assertSame(1, $r['month_green']);
        $this->assertSame(4, $r['total']);
        $this->assertSame('Desember 2026', $r['month_label']);
    }

    public function test_recent_activities_are_limited_newest_first_and_isolated_per_profile(): void
    {
        [$user, $p] = $this->awardee();
        [, $other] = $this->awardee();
        foreach (range(1, 5) as $i) {
            $this->activity($p, 'org', sprintf('2026-12-%02d', $i), "Milik saya {$i}");
        }
        $this->activity($other, 'org', '2026-12-10', 'Milik orang lain');

        $recent = app(DashboardProgressService::class)->progress($p)['activities']['recent'];
        $this->assertCount(DashboardProgressService::RECENT_ACTIVITIES, $recent);
        $this->assertSame(['Milik saya 5', 'Milik saya 4', 'Milik saya 3'], $recent->pluck('title')->all());

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('Milik orang lain');
    }
}
