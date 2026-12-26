<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;
use ZipArchive;

class AuditExportLoginTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_login_and_logout_are_logged_for_the_profile(): void
    {
        [$user, $p] = $this->awardee();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertSame(1, AuditLog::where('profile_id', $p->id)->where('event', 'login')->count());
        $this->assertSame(1, AuditLog::where('profile_id', $p->id)->where('event', 'logout')->count());
    }

    public function test_failed_login_and_users_without_profile_are_not_logged(): void
    {
        [$user] = $this->awardee();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');

        $orphan = User::factory()->create();
        $this->post(route('login'), ['email' => $orphan->email, 'password' => 'password'])->assertRedirect();

        $this->assertSame(0, AuditLog::whereIn('event', ['login', 'logout'])->count());
    }

    public function test_zip_export_is_logged_with_format_and_without_report_content(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ext-zip tidak tersedia.');
        }

        [$user, $p] = $this->awardee();
        $report = $p->reports()->create(['report_type' => 'monthly', 'year' => 2026, 'month' => 12]);

        $this->actingAs($user)->get(route('reports.zip', $report))->assertOk();

        $log = AuditLog::where('profile_id', $p->id)->where('event', 'export')->first();

        $this->assertNotNull($log);
        $this->assertSame('report', $log->subject_type);
        $this->assertSame($report->id, $log->subject_id);
        $this->assertSame('ZIP', $log->details['Format']);
        $this->assertSame($report->title(), $log->subject_label);
    }

    public function test_xlsx_and_pdf_exports_are_logged_when_packages_exist(): void
    {
        [$user, $p] = $this->awardee();
        $report = $p->reports()->create(['report_type' => 'monthly', 'year' => 2026, 'month' => 12]);

        if (class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $this->actingAs($user)->get(route('reports.xlsx', $report))->assertOk();
            $this->assertSame(1, AuditLog::where('event', 'export')->where('details->Format', 'Excel')->count());
        }

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->actingAs($user)->get(route('reports.pdf', ['report' => $report, 'attachments' => 1]))->assertOk();
            $log = AuditLog::where('event', 'export')->where('details->Format', 'PDF')->first();
            $this->assertNotNull($log);
            $this->assertSame('ya', $log->details['Dengan lampiran']);
        }

        $this->assertTrue(true);
    }

    public function test_denied_export_is_not_logged_and_log_page_lists_new_events(): void
    {
        [, $p] = $this->awardee();
        $report = $p->reports()->create(['report_type' => 'monthly', 'year' => 2026, 'month' => 12]);

        $intruder = User::factory()->create();
        Profile::create(['user_id' => $intruder->id, 'name' => 'X', 'program_study' => 'S1', 'university' => 'U', 'cohort_year' => 2024]);

        $this->actingAs($intruder)->get(route('reports.zip', $report))->assertNotFound();
        $this->assertSame(0, AuditLog::where('event', 'export')->count());

        AuditLog::record('export', $report, $report->title(), ['Format' => 'ZIP'], $p->id);
        $owner = $p->user_id;
        $this->actingAs(User::find($owner))->get(route('audit.index', ['event' => 'export']))
            ->assertOk()->assertSee('Ekspor')->assertSee('Format');
    }
}
