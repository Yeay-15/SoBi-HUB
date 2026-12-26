<?php

namespace Tests\Feature;

use App\Services\DashboardChartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_trend_covers_six_months_ending_at_current_month_with_living_pocket_only(): void
    {
        [, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000.00'); // Des 2026 – Nov 2027, 1 jt/bulan
        $this->expense($p, 'living', '400000.00', '2026-12-05');
        $this->expense($p, 'ukt', '1500000.00', '2026-12-06'); // pos UKT tidak masuk tren

        $trend = app(DashboardChartService::class)->charts($p, Carbon::create(2027, 1, 10))['trend'];

        $this->assertCount(6, $trend);
        $this->assertSame(['Agt', 'Sep', 'Okt', 'Nov', 'Des', 'Jan'], array_column($trend, 'label'));

        $des = $trend[4];
        $this->assertSame('1000000.00', $des['allocated']);
        $this->assertSame('400000.00', $des['realized']);
        $this->assertSame(100, $des['allocated_h']);   // nilai terbesar = 100%
        $this->assertSame(40, $des['realized_h']);
        $this->assertSame('saving', $des['status']);

        $this->assertSame('0.00', $trend[0]['allocated']); // Agustus sebelum dana cair
        $this->assertSame(0, $trend[0]['allocated_h']);
        $this->assertSame('none', $trend[0]['status']);
        $this->assertSame('1000000.00', $trend[5]['allocated']); // Januari: plafon ada, belum ada realisasi
    }

    public function test_overbudget_month_is_flagged_and_tiny_values_stay_visible(): void
    {
        [, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000.00');
        $this->expense($p, 'living', '1500000.00', '2026-12-05'); // > plafon 1 jt
        $this->expense($p, 'living', '1000.00', '2027-01-05');    // sangat kecil

        $trend = app(DashboardChartService::class)->charts($p, Carbon::create(2027, 1, 10))['trend'];

        $this->assertSame('overbudget', $trend[4]['status']);
        $this->assertSame(100, $trend[4]['realized_h']);
        $this->assertGreaterThanOrEqual(3, $trend[5]['realized_h']);
    }

    public function test_categories_are_sorted_include_all_pockets_and_ignore_other_months_and_profiles(): void
    {
        [, $p] = $this->awardee();
        [, $other] = $this->awardee();

        $this->expense($p, 'living', '300000.00', '2026-12-05');                // Makan & Konsumsi
        $this->expense($p, 'living', '100000.00', '2026-12-09');                // Makan & Konsumsi
        $this->expense($p, 'ukt', '600000.00', '2026-12-06');                   // UKT / SPP
        $this->expense($p, 'living', '777000.00', '2026-11-20');                // bulan lain
        $this->expense($other, 'living', '999000.00', '2026-12-05');            // profil lain

        $c = app(DashboardChartService::class)->charts($p, Carbon::create(2026, 12, 15));

        $this->assertSame(['UKT / SPP', 'Makan & Konsumsi'], array_column($c['categories'], 'name'));
        $this->assertSame('400000.00', $c['categories'][1]['amount']);
        $this->assertSame(60, $c['categories'][0]['percent']);
        $this->assertSame(40, $c['categories'][1]['percent']);
        $this->assertSame('1000000.00', $c['categories_total']);
        $this->assertSame('Desember 2026', $c['month_label']);
    }

    public function test_empty_profile_gets_empty_states(): void
    {
        [, $p] = $this->awardee();

        $c = app(DashboardChartService::class)->charts($p, Carbon::create(2026, 12, 15));

        $this->assertTrue($c['trend_empty']);
        $this->assertSame([], $c['categories']);
        $this->assertSame('0.00', $c['categories_total']);
    }

    public function test_dashboard_renders_both_charts(): void
    {
        [$user, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000.00');
        $this->expense($p, 'living', '250000.00', now()->format('Y-m-d'));

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Plafon vs Realisasi')
            ->assertSee('Pengeluaran per Kategori')
            ->assertSee('Makan &amp; Konsumsi', false);

        [$empty] = $this->awardee();
        $this->actingAs($empty)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada pengeluaran bulan ini.');
    }

    public function test_pace_chart_accumulates_living_spending_up_to_today_and_projects_month_end(): void
    {
        [, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000.00'); // plafon Des 2026 = 1 jt
        $this->expense($p, 'living', '300000.00', '2026-12-02');
        $this->expense($p, 'living', '200000.00', '2026-12-09');
        $this->expense($p, 'living', '900000.00', '2026-12-20'); // setelah "hari ini": tidak dihitung
        $this->expense($p, 'ukt', '2000000.00', '2026-12-03');    // pos UKT tidak ikut

        $pace = app(DashboardChartService::class)->charts($p, Carbon::create(2026, 12, 10))['pace'];

        $this->assertTrue($pace['has_data']);
        $this->assertSame('500000.00', $pace['spent']);
        $this->assertSame('1000000.00', $pace['ceiling']);
        $this->assertSame('1550000.00', $pace['projected']); // 500 rb / 10 hari * 31 hari
        $this->assertSame('warning', $pace['status']);
        $this->assertStringStartsWith('0,100', $pace['points']);
        $this->assertStringEndsWith('30,50', $pace['points']);
        $this->assertEquals(0, $pace['ceiling_y']);
    }

    public function test_pace_chart_is_empty_without_allocation_or_spending(): void
    {
        [, $p] = $this->awardee();

        $pace = app(DashboardChartService::class)->charts($p, Carbon::create(2026, 12, 10))['pace'];

        $this->assertFalse($pace['has_data']);
        $this->assertSame('none', $pace['status']);
        $this->assertNull($pace['ceiling_y']);
    }

    public function test_gpa_series_follows_semesters_and_threshold(): void
    {
        [, $p] = $this->awardee();
        $p->academicRecords()->create(['semester_no' => 1, 'academic_year' => '2024/2025', 'status' => 'aktif', 'ips' => '3.20', 'ipk' => '3.20']);
        $p->academicRecords()->create(['semester_no' => 2, 'academic_year' => '2024/2025', 'status' => 'aktif', 'ips' => '3.60', 'ipk' => '3.40']);
        $p->update(['gpa_threshold' => '3.00']);

        $gpa = app(DashboardChartService::class)->charts($p->refresh(), Carbon::create(2026, 12, 10))['gpa'];

        $this->assertTrue($gpa['has_data']);
        $this->assertSame(['S1', 'S2'], array_column($gpa['labels'], 'label'));
        $this->assertSame(['3.20', '3.40'], array_column($gpa['ipk'], 'value'));
        $this->assertEquals(25, $gpa['threshold_y']); // 3.00 dari skala 0..4 → y = 100 - 75
        $this->assertSame('0,' . $gpa['ipk'][0]['y'] . ' 100,' . $gpa['ipk'][1]['y'], $gpa['ipk_line']);
    }

    public function test_dashboard_has_no_emoji_and_shows_new_charts(): void
    {
        [$user, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000.00');
        $this->expense($p, 'living', '250000.00', now()->format('Y-m-d'));

        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Laju Pengeluaran')->assertSee('Akademik')->assertSee('Checklist Kesiapan Cepat')
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html);
    }
}
