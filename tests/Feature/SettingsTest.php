<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Gilang Akbar Hadikosyah', 'nim' => '240170133', 'program_study' => 'S1 Teknik Informatika',
            'university' => 'Universitas Malikussaleh', 'cohort_year' => 2024, 'academic_status' => 'aktif',
            'gpa_threshold' => '3.25', 'report_due_day' => 7, 'carry_over_enabled' => '1',
        ], $override);
    }

    public function test_settings_update_and_carry_over_toggle(): void
    {
        [$user, $p] = $this->awardee();

        $this->actingAs($user)->put(route('settings.update'), $this->payload())->assertRedirect(route('settings.edit'));
        $p->refresh();
        $this->assertSame('3.25', $p->gpa_threshold);
        $this->assertSame(7, $p->report_due_day);
        $this->assertTrue($p->carry_over_enabled);

        $unchecked = $this->payload();
        unset($unchecked['carry_over_enabled']);
        $this->actingAs($user)->put(route('settings.update'), $unchecked)->assertRedirect();
        $this->assertFalse($p->refresh()->carry_over_enabled);
    }

    public function test_batch_name_is_saved_and_optional(): void
    {
        [$user, $p] = $this->awardee();

        $this->actingAs($user)->put(route('settings.update'), $this->payload(['batch_name' => 'PFS 13']))->assertRedirect(route('settings.edit'));
        $this->assertSame('PFS 13', $p->refresh()->batch_name);

        $this->actingAs($user)->get(route('settings.edit'))->assertOk()->assertSee('PFS 13');

        $this->actingAs($user)->put(route('settings.update'), $this->payload(['batch_name' => '']))->assertRedirect();
        $this->assertNull($p->refresh()->batch_name);
    }

    public function test_validation_and_unique_nim(): void
    {
        [$user] = $this->awardee();
        $this->awardee(['nim' => '999999999']);

        $this->actingAs($user)->put(route('settings.update'), $this->payload(['gpa_threshold' => '5']))->assertSessionHasErrors('gpa_threshold');
        $this->actingAs($user)->put(route('settings.update'), $this->payload(['report_due_day' => 31]))->assertSessionHasErrors('report_due_day');
        $this->actingAs($user)->put(route('settings.update'), $this->payload(['nim' => '999999999']))->assertSessionHasErrors('nim');
    }

    public function test_threshold_change_flows_into_academic_status(): void
    {
        [$user, $p] = $this->awardee(['gpa_threshold' => '3.00']);
        $record = $p->academicRecords()->create(['semester_no' => 1, 'academic_year' => '2024/2025', 'status' => 'aktif', 'ipk' => '3.30']);

        $this->assertSame('safe', $record->gpaStatus($p->gpa_threshold)->value);

        $this->actingAs($user)->put(route('settings.update'), $this->payload(['gpa_threshold' => '3.25']))->assertRedirect();
        $this->assertSame('warning', $record->gpaStatus($p->refresh()->gpa_threshold)->value);
    }
}
