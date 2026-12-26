<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    public function test_creating_a_transaction_is_logged_for_its_profile(): void
    {
        [, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');

        $log = AuditLog::where('profile_id', $p->id)->where('event', 'created')->where('subject_type', 'transaction')->first();

        $this->assertNotNull($log);
        $this->assertSame($tx->id, $log->subject_id);
        $this->assertStringContainsString('Rp 50.000', $log->subject_label);
    }

    public function test_update_logs_old_and_new_values_and_ignores_noise(): void
    {
        [, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');

        $tx->update(['amount' => '75000.00']);
        $tx->update(['receipt_status' => 'attached']); // turunan otomatis: tidak dicatat
        $tx->touch();                                  // hanya updated_at: tidak dicatat

        $updates = AuditLog::where('event', 'updated')->get();

        $this->assertCount(1, $updates);
        $change = $updates->first()->details['amount'];
        $this->assertSame('75000.00', $change['new']);
        $this->assertNotNull($change['old']);
        $this->assertArrayNotHasKey('receipt_status', $updates->first()->details);
    }

    public function test_deleting_a_transaction_is_logged_with_label_snapshot(): void
    {
        [, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');

        app(TransactionService::class)->delete($tx);

        $log = AuditLog::where('event', 'deleted')->where('subject_type', 'transaction')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Uji living', $log->subject_label); // label tetap terbaca walau barisnya sudah hilang
    }

    public function test_report_content_is_not_copied_into_the_log(): void
    {
        [, $p] = $this->awardee();
        $report = $p->reports()->create(['report_type' => 'monthly', 'year' => 2026, 'month' => 12, 'status' => 'draft']);

        $report->update(['narrative_json' => ['ringkasan' => 'RAHASIA-NARASI-XYZ']]);

        $log = AuditLog::where('subject_type', 'report')->where('event', 'updated')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('RAHASIA-NARASI-XYZ', json_encode($log->details));
    }

    public function test_log_page_shows_only_own_entries_and_supports_filters(): void
    {
        $this->withoutVite();
        [$user, $p] = $this->awardee();
        [, $other] = $this->awardee();

        $this->expense($p, 'living', '11111.00');
        $this->expense($other, 'living', '99999.00');
        $p->activities()->create(['type' => 'org', 'title' => 'Panitia Uji', 'start_date' => '2026-12-01', 'progress_status' => 'selesai']);

        $this->actingAs($user)->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Rp 11.111')
            ->assertSee('Panitia Uji')
            ->assertDontSee('99.999');

        $this->actingAs($user)->get(route('audit.index', ['subject' => 'activity']))
            ->assertOk()
            ->assertSee('Panitia Uji')
            ->assertDontSee('Rp 11.111');

        $this->actingAs($user)->get(route('audit.index', ['subject' => 'bukan-kunci']))->assertSessionHasErrors('subject');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('audit.index'))->assertRedirect(route('login'));
    }
}
