<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Report;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    /** @return array{0: \App\Models\User, 1: Profile, 2: Report, 3: Transaction} */
    private function scenario(): array
    {
        [$user, $p] = $this->awardee();
        $this->disbursement($p, 'living', '12000000', '2026-12-01');
        $tx = $this->expense($p, 'living', '50000', '2026-12-05', 'attached');

        Storage::disk('local')->put('attachments/receipts/r.png', base64_decode(self::PNG));
        $tx->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'receipt', 'file_path' => 'attachments/receipts/r.png',
            'original_name' => 'struk.png', 'mime_type' => 'image/png', 'size_bytes' => 70,
        ]);

        $act = $p->activities()->create(['type' => 'aksi_sobi', 'title' => 'Tanam Mangrove', 'start_date' => '2026-12-10', 'progress_status' => 'selesai']);
        Storage::disk('local')->put('attachments/activities/f.png', base64_decode(self::PNG));
        $act->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'photo', 'file_path' => 'attachments/activities/f.png',
            'original_name' => 'foto.png', 'mime_type' => 'image/png', 'size_bytes' => 70, 'caption' => 'Foto bersama', 'has_sobi_attribute' => true,
        ]);

        $report = $p->reports()->create(['report_type' => 'monthly', 'year' => 2026, 'month' => 12]);

        return [$user, $p, $report, $tx];
    }

    public function test_pdf_is_generated_with_and_without_attachments(): void
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('barryvdh/laravel-dompdf belum terpasang.');
        }
        [$user, , $report] = $this->scenario();

        foreach ([[], ['attachments' => 1]] as $query) {
            $res = $this->actingAs($user)->get(route('reports.pdf', ['report' => $report] + $query));
            $res->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
    }

    public function test_pdf_and_xlsx_are_private_to_owner(): void
    {
        [, , $report] = $this->scenario();
        $intruder = \App\Models\User::factory()->create();
        Profile::create(['user_id' => $intruder->id, 'name' => 'X', 'program_study' => 'S1', 'university' => 'U', 'cohort_year' => 2024]);

        $this->actingAs($intruder)->get(route('reports.pdf', $report))->assertNotFound();
        $this->get(route('reports.xlsx', $report))->assertNotFound();
    }

    public function test_xlsx_has_four_sheets_and_text_is_never_a_formula(): void
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $this->markTestSkipped('phpoffice/phpspreadsheet belum terpasang.');
        }
        [$user, , $report, $tx] = $this->scenario();
        $tx->update(['description' => '=1+1']);

        $res = $this->actingAs($user)->get(route('reports.xlsx', $report));
        $res->assertOk();

        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($res->baseResponse->getFile()->getPathname());
        $this->assertSame(['Ringkasan', 'Rincian Biaya Hidup', 'Rincian UKT', 'Log Aktivitas'], $book->getSheetNames());

        $living = $book->getSheetByName('Rincian Biaya Hidup');
        $this->assertSame('=1+1', $living->getCell('D2')->getValue());
        $this->assertSame('s', $living->getCell('D2')->getDataType());
        $this->assertEquals(50000, $living->getCell('F2')->getValue());
        $this->assertSame('Tanam Mangrove', $book->getSheetByName('Log Aktivitas')->getCell('D2')->getValue());
    }

    public function test_show_page_still_renders_without_export_packages(): void
    {
        [$user, , $report] = $this->scenario();

        $this->actingAs($user)->get(route('reports.show', $report))->assertOk()->assertSee('Ekspor & Status', false);
    }
}
