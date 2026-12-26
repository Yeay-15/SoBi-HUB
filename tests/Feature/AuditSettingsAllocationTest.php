<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class AuditSettingsAllocationTest extends TestCase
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
            'name' => 'Penerima Uji', 'nim' => '240170133', 'program_study' => 'S1 Teknik Informatika',
            'university' => 'Universitas Malikussaleh', 'cohort_year' => 2024, 'academic_status' => 'aktif',
            'gpa_threshold' => '3.00', 'report_due_day' => 5,
        ], $override);
    }

    public function test_creating_the_profile_is_not_logged(): void
    {
        [, $p] = $this->awardee();

        $this->assertSame(0, AuditLog::where('profile_id', $p->id)->count());
    }

    public function test_settings_change_logs_old_and_new_values_only_for_changed_fields(): void
    {
        [$user, $p] = $this->awardee(['name' => 'Penerima Uji', 'nim' => '240170133']);

        $this->actingAs($user)->put(route('settings.update'), $this->payload([
            'gpa_threshold' => '3.25', 'report_due_day' => 7, 'carry_over_enabled' => '1',
        ]))->assertRedirect(route('settings.edit'));

        $log = AuditLog::where('profile_id', $p->id)->where('event', 'updated')->where('subject_type', 'profile')->first();

        $this->assertNotNull($log);
        $this->assertSame($p->id, $log->subject_id);
        $this->assertEquals(3.0, (float) $log->details['gpa_threshold']['old']); // SQLite bisa mengembalikan "3" atau "3.00"
        $this->assertSame('3.25', $log->details['gpa_threshold']['new']);
        $this->assertSame(['5', '7'], [$log->details['report_due_day']['old'], $log->details['report_due_day']['new']]);
        $this->assertSame(['0', '1'], [$log->details['carry_over_enabled']['old'], $log->details['carry_over_enabled']['new']]);
        $this->assertArrayNotHasKey('name', $log->details);
        $this->assertArrayNotHasKey('university', $log->details);
    }

    public function test_saving_unchanged_settings_logs_nothing(): void
    {
        [$user, $p] = $this->awardee(['name' => 'Penerima Uji', 'nim' => '240170133']);

        $this->actingAs($user)->put(route('settings.update'), $this->payload())->assertRedirect();

        $this->assertSame(0, AuditLog::where('profile_id', $p->id)->where('subject_type', 'profile')->count());
    }

    public function test_override_and_reset_are_logged_with_old_and_new_amount(): void
    {
        [$user, $p] = $this->awardee();
        $d = $this->disbursement($p, 'living', '12000000.00');
        $january = $d->allocations()->where('year', 2027)->where('month', 1)->firstOrFail();
        $original = $january->allocated_amount;

        $this->actingAs($user)->patch(route('allocations.update', $january), ['allocated_amount' => '500000.00'])->assertRedirect();

        $override = AuditLog::where('profile_id', $p->id)->where('event', 'override')->first();
        $this->assertNotNull($override);
        $this->assertSame('funding', $override->subject_type);
        $this->assertSame($d->id, $override->subject_id);
        $this->assertSame($original, $override->details['allocated_amount']['old']);
        $this->assertSame('500000.00', $override->details['allocated_amount']['new']);
        $this->assertStringContainsString('Januari 2027', $override->subject_label);

        $this->actingAs($user)->delete(route('allocations.reset', $january))->assertRedirect();

        $reset = AuditLog::where('profile_id', $p->id)->where('event', 'reset')->first();
        $this->assertNotNull($reset);
        $this->assertSame('500000.00', $reset->details['allocated_amount']['old']);
        $this->assertNotSame('500000.00', $reset->details['allocated_amount']['new']);
        $this->assertNotNull($reset->details['allocated_amount']['new']);
    }

    public function test_denied_override_is_not_logged_and_new_events_show_on_log_page(): void
    {
        [$owner, $p] = $this->awardee();
        $d = $this->disbursement($p, 'living', '12000000.00');
        $january = $d->allocations()->where('year', 2027)->where('month', 1)->firstOrFail();
        [$intruder] = $this->awardee();

        $this->actingAs($intruder)->patch(route('allocations.update', $january), ['allocated_amount' => '1'])->assertNotFound();
        $this->assertSame(0, AuditLog::where('event', 'override')->count());

        $this->actingAs($owner)->patch(route('allocations.update', $january), ['allocated_amount' => '500000.00']);
        $this->actingAs(User::find($owner->id))->get(route('audit.index', ['event' => 'override']))
            ->assertOk()->assertSee('Override alokasi')->assertSee('Nominal alokasi');
    }
}
