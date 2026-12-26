<?php

namespace Tests\Feature;

use App\Services\BalanceSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class BalanceSummaryTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_dual_pocket_balances_are_kept_separate(): void
    {
        [, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000.00');
        $this->disbursement($p, 'ukt', '5000000.00');
        $this->disbursement($p, 'program', '1000000.00');
        $this->expense($p, 'living', '2000000.00', '2026-12-05', 'attached');
        $this->expense($p, 'ukt', '1500000.00', '2026-12-06');

        $s = app(BalanceSummaryService::class)->summary($p, Carbon::create(2026, 12, 15));

        $this->assertSame('14500000.00', $s['total_remaining']);   // 18jt masuk - 3,5jt keluar
        $this->assertSame('10000000.00', $s['living_remaining']);  // 12jt - 2jt
        $this->assertSame('3500000.00', $s['ukt_remaining']);      // 5jt - 1,5jt
        $this->assertSame(1, $s['pending_count']);                 // hanya transaksi UKT yang pending

        $m = $s['month'];
        $this->assertSame('1000000.00', $m['ceiling']);            // 12jt / 12
        $this->assertSame('2000000.00', $m['realized']);           // transaksi UKT tidak ikut
        $this->assertSame(100, $m['percent']);
        $this->assertSame('overbudget', $m['status']);
        $this->assertSame(5.0, $s['runway_months']);               // 10jt / rata-rata 2jt per bulan
    }

    public function test_carry_over_is_applied_only_when_enabled(): void
    {
        [, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000.00');
        $this->expense($p, 'living', '400000.00', '2026-12-05');
        $now = Carbon::create(2027, 1, 10);

        $off = app(BalanceSummaryService::class)->summary($p, $now)['month'];
        $this->assertSame('1000000.00', $off['ceiling']);

        $p->update(['carry_over_enabled' => true]);
        $on = app(BalanceSummaryService::class)->summary($p->refresh(), $now)['month'];
        $this->assertSame('600000.00', $on['carry_over']);         // 1jt - 400rb dari Desember
        $this->assertSame('1600000.00', $on['ceiling']);
        $this->assertSame('saving', $on['status']);
    }

    public function test_dashboard_renders_for_awardee_with_no_data(): void
    {
        [$user] = $this->awardee();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Total Sisa Dana Sobat Bumi');
    }
}
