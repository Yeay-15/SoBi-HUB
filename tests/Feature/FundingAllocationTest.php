<?php

namespace Tests\Feature;

use App\Models\MonthlyAllocation;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class FundingAllocationTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_split_always_sums_exactly(): void
    {
        foreach ([1_000_000_000, 1_234_567_891, 1, 11, 100] as $cents) {
            $parts = Money::split($cents, 12);
            $this->assertCount(12, $parts);
            $this->assertSame($cents, array_sum($parts));
        }
    }

    public function test_living_disbursement_creates_12_envelopes_with_exact_rounding(): void
    {
        [$user, $profile] = $this->awardee();

        $this->actingAs($user)->post(route('funding.store'), [
            'period_year' => 2026, 'pocket' => 'living', 'amount' => '10000000.00',
            'received_at' => '2026-12-10', 'coverage_months' => 12,
        ])->assertRedirect();

        $rows = MonthlyAllocation::orderBy('year')->orderBy('month')->get();

        $this->assertCount(12, $rows);
        $this->assertSame([2026, 12], [$rows->first()->year, $rows->first()->month]);
        $this->assertSame([2027, 11], [$rows->last()->year, $rows->last()->month]);
        $this->assertSame('833333.33', $rows->first()->allocated_amount);
        $this->assertSame('833333.37', $rows->last()->allocated_amount); // selisih pembulatan di bulan terakhir
        $this->assertSame(1_000_000_000, $rows->sum(fn ($r) => Money::toCents($r->allocated_amount)));
        $this->assertFalse($rows->contains('is_manual_override', true));
    }

    public function test_coverage_start_month_sets_first_envelope_regardless_of_received_date(): void
    {
        [$user] = $this->awardee();

        $this->actingAs($user)->post(route('funding.store'), [
            'period_year' => 2026, 'pocket' => 'living', 'amount' => '4500000',
            'received_at' => '2026-12-02', 'coverage_months' => 6, 'coverage_start_month' => 7,
        ])->assertRedirect();

        $rows = MonthlyAllocation::orderBy('year')->orderBy('month')->get();

        $this->assertCount(6, $rows);
        $this->assertSame([2026, 7], [$rows->first()->year, $rows->first()->month]);
        $this->assertSame([2026, 12], [$rows->last()->year, $rows->last()->month]);
        $this->assertSame('750000.00', $rows->first()->allocated_amount);
    }

    public function test_allocation_update_and_reset_return_json_for_ajax(): void
    {
        [$user, $profile] = $this->awardee();
        $d = $this->disbursement($profile, 'living', '1200000.00', '2026-12-01', 12);
        $row = $d->allocations()->orderBy('year')->orderBy('month')->first();

        $this->actingAs($user)->patchJson(route('allocations.update', $row), ['allocated_amount' => '500000'])
            ->assertOk()->assertJsonStructure(['message']);

        $this->actingAs($user)->deleteJson(route('allocations.reset', $row->fresh()))
            ->assertOk()->assertJsonStructure(['message']);

        $this->actingAs($user)->patchJson(route('allocations.update', $d->allocations()->first()), ['allocated_amount' => 'abc'])
            ->assertStatus(422)->assertJsonValidationErrors('allocated_amount');
    }

    public function test_ukt_disbursement_requires_semester_and_stores_it_without_envelopes(): void
    {
        [$user] = $this->awardee();

        $this->actingAs($user)->post(route('funding.store'), [
            'period_year' => 2026, 'pocket' => 'ukt', 'amount' => '6000000',
            'received_at' => '2026-12-02',
        ])->assertSessionHasErrors('semester_term');

        $this->actingAs($user)->post(route('funding.store'), [
            'period_year' => 2026, 'pocket' => 'ukt', 'amount' => '6000000',
            'received_at' => '2026-12-02', 'semester_term' => 'ganjil',
        ])->assertRedirect();

        $d = \App\Models\FundingDisbursement::firstOrFail();
        $this->assertSame('ganjil', $d->semester_term);
        $this->assertSame('Semester Ganjil 2026/2027', $d->periodLabel());
        $this->assertSame(0, MonthlyAllocation::count());
    }

    public function test_ukt_and_program_disbursements_create_no_envelopes(): void
    {
        [, $profile] = $this->awardee();
        $this->disbursement($profile, 'ukt', '5000000.00');
        $this->disbursement($profile, 'program', '1000000.00');

        $this->assertSame(0, MonthlyAllocation::count());
    }

    public function test_manual_override_is_saved_and_survives_resync(): void
    {
        [$user, $profile] = $this->awardee();
        $d = $this->disbursement($profile, 'living', '12000000.00');
        $january = $d->allocations()->where('year', 2027)->where('month', 1)->firstOrFail();

        $this->actingAs($user)->patch(route('allocations.update', $january), ['allocated_amount' => '500000.00'])
            ->assertRedirect();

        $this->assertTrue($january->refresh()->is_manual_override);

        $this->actingAs($user)->put(route('funding.update', $d), [
            'period_year' => 2026, 'pocket' => 'living', 'amount' => '12000000.00',
            'received_at' => '2026-12-01', 'coverage_months' => 12,
        ])->assertRedirect();

        $rows = $d->allocations()->get();
        $this->assertCount(12, $rows);
        $this->assertSame('500000.00', $rows->firstWhere(fn ($r) => $r->year === 2027 && $r->month === 1)->allocated_amount);
        $this->assertSame(1_200_000_000, $rows->sum(fn ($r) => Money::toCents($r->allocated_amount)));
    }

    public function test_user_cannot_override_another_users_allocation(): void
    {
        [, $owner] = $this->awardee();
        [$intruder] = $this->awardee();
        $allocation = $this->disbursement($owner, 'living', '12000000.00')->allocations()->first();

        $this->actingAs($intruder)->patch(route('allocations.update', $allocation), ['allocated_amount' => '1'])
            ->assertNotFound();
    }
}
