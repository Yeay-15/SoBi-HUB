<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class TransactionCsvImportTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    private const HEADER = "tanggal;nominal;pos;kategori;metode;merchant;deskripsi;status_bukti\n";

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->category();                        // Makan & Konsumsi (living)
        $this->category('UKT / SPP', 'ukt');
    }

    private function csv(string $body, string $header = self::HEADER, string $name = 'data.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $header.$body);
    }

    private function preview($user, UploadedFile $file)
    {
        return $this->actingAs($user)->post(route('transactions.import.preview'), ['csv' => $file]);
    }

    private function tokenFrom($response): string
    {
        $this->assertSame(1, preg_match('/name="token" value="([A-Za-z0-9]{40})"/', $response->getContent(), $m), 'Token pratinjau tidak ditemukan');

        return $m[1];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('transactions.import'))->assertRedirect(route('login'));
        $this->get(route('transactions.import.template'))->assertRedirect(route('login'));
        $this->post(route('transactions.import.preview'))->assertRedirect(route('login'));
        $this->post(route('transactions.import.store'))->assertRedirect(route('login'));
    }

    public function test_import_page_and_template_render(): void
    {
        [$user] = $this->awardee();

        $this->actingAs($user)->get(route('transactions.import'))->assertOk()->assertSee('Makan &amp; Konsumsi', false);

        $response = $this->actingAs($user)->get(route('transactions.import.template'))->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('tanggal;nominal;pos;kategori', $response->getContent());
    }

    public function test_preview_reports_valid_and_invalid_rows_without_saving(): void
    {
        [$user] = $this->awardee();

        $response = $this->preview($user, $this->csv(
            "2026-12-05;25000;;Makan & Konsumsi;qris;Warung;Makan siang;\n".
            "06/12/2026;Rp 1.250.000;;UKT / SPP;transfer;;Cicilan;self_declared\n".
            "2026-12-07;5000;;Hiburan;cash;;Nonton;\n"
        ))->assertOk();

        $response->assertSee('3 baris')->assertSee('2 valid')->assertSee('1 galat')->assertSee('tidak dikenal');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_confirm_imports_valid_rows_with_correct_values(): void
    {
        [$user, $p] = $this->awardee();

        $token = $this->tokenFrom($this->preview($user, $this->csv(
            "2026-12-05;25000;;Makan & Konsumsi;qris;Warung;Makan siang;\n".
            "06/12/2026;Rp 1.250.000,00;;UKT / SPP;transfer;;Cicilan UKT;self_declared\n".
            "2026-12-07;5000;;Hiburan;cash;;Nonton;\n"
        )));

        $this->actingAs($user)->post(route('transactions.import.store'), ['token' => $token])
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('transactions', 2);

        $food = Transaction::where('description', 'Makan siang')->firstOrFail();
        $this->assertSame($p->id, (int) $food->profile_id);
        $this->assertSame('25000.00', $food->amount);
        $this->assertSame('living', $food->pocket->value);
        $this->assertSame('qris', $food->payment_method->value);
        $this->assertSame('pending', $food->receipt_status->value);
        $this->assertSame([2026, 12], [$food->report_year, $food->report_month]);

        $ukt = Transaction::where('description', 'Cicilan UKT')->firstOrFail();
        $this->assertSame('1250000.00', $ukt->amount);
        $this->assertSame('ukt', $ukt->pocket->value);
        $this->assertSame('self_declared', $ukt->receipt_status->value);
        $this->assertSame('2026-12-06', $ukt->tx_date->format('Y-m-d'));
    }

    public function test_import_logs_one_summary_entry_instead_of_one_per_row(): void
    {
        [$user] = $this->awardee();

        $token = $this->tokenFrom($this->preview($user, $this->csv(
            "2026-12-05;25000;;Makan & Konsumsi;qris;;A;\n2026-12-06;26000;;Makan & Konsumsi;qris;;B;\n"
        )));
        $this->actingAs($user)->post(route('transactions.import.store'), ['token' => $token]);

        $this->assertSame(1, AuditLog::where('event', 'import')->count());
        $this->assertSame(0, AuditLog::where('subject_type', 'transaction')->where('event', 'created')->count());
        $this->assertSame(2, AuditLog::where('event', 'import')->first()->details['dibuat']);
    }

    public function test_semicolon_comma_and_windows_1252_files_are_read(): void
    {
        [$user] = $this->awardee();

        $comma = $this->csv("2026-12-05,25000,Makan & Konsumsi,Kopi\n", "tanggal,nominal,kategori,deskripsi\n");
        $this->preview($user, $comma)->assertOk()->assertSee('1 valid');

        $latin = UploadedFile::fake()->createWithContent(
            'excel.csv',
            mb_convert_encoding("tanggal;nominal;kategori;deskripsi\n2026-12-05;25000;Makan & Konsumsi;Café\n", 'Windows-1252', 'UTF-8')
        );
        $this->preview($user, $latin)->assertOk()->assertSee('Café');
    }

    public function test_rows_similar_to_existing_data_are_flagged_and_skipped_by_default(): void
    {
        [$user, $p] = $this->awardee();
        $this->expense($p, 'living', '25000.00', '2026-12-05');

        $body = "2026-12-05;25000;;Makan & Konsumsi;qris;;Makan siang;\n2026-12-06;30000;;Makan & Konsumsi;qris;;Makan malam;\n";

        $response = $this->preview($user, $this->csv($body))->assertOk()->assertSee('1 mirip duplikat');
        $this->actingAs($user)->post(route('transactions.import.store'), ['token' => $this->tokenFrom($response)])
            ->assertSessionHas('status', fn ($s) => str_contains($s, '1 pengeluaran diimpor') && str_contains($s, '1 baris duplikat dilewati'));
        $this->assertDatabaseCount('transactions', 2); // 1 lama + 1 baru

        $response = $this->preview($user, $this->csv($body));
        $this->actingAs($user)->post(route('transactions.import.store'), ['token' => $this->tokenFrom($response), 'include_duplicates' => '1']);
        $this->assertDatabaseCount('transactions', 4); // dua baris, kini termasuk duplikat
    }

    public function test_duplicate_rows_inside_the_same_file_are_flagged(): void
    {
        [$user] = $this->awardee();

        $response = $this->preview($user, $this->csv(
            "2026-12-05;25000;;Makan & Konsumsi;qris;;A;\n2026-12-05;25000;;Makan & Konsumsi;qris;;B;\n"
        ))->assertOk()->assertSee('1 mirip duplikat');

        $this->actingAs($user)->post(route('transactions.import.store'), ['token' => $this->tokenFrom($response)]);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_preview_token_is_single_use(): void
    {
        [$user] = $this->awardee();
        $token = $this->tokenFrom($this->preview($user, $this->csv("2026-12-05;25000;;Makan & Konsumsi;qris;;A;\n")));

        $this->actingAs($user)->post(route('transactions.import.store'), ['token' => $token])->assertRedirect(route('transactions.index'));
        $this->actingAs($user)->post(route('transactions.import.store'), ['token' => $token])
            ->assertRedirect(route('transactions.import'))->assertSessionHasErrors('csv');

        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_another_awardee_cannot_use_my_preview_token(): void
    {
        [$owner] = $this->awardee();
        [$intruder] = $this->awardee();
        $token = $this->tokenFrom($this->preview($owner, $this->csv("2026-12-05;25000;;Makan & Konsumsi;qris;;A;\n")));

        $this->actingAs($intruder)->post(route('transactions.import.store'), ['token' => $token])
            ->assertRedirect(route('transactions.import'))->assertSessionHasErrors('csv');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_file_level_problems_are_rejected_with_a_message(): void
    {
        [$user] = $this->awardee();

        // kolom wajib hilang
        $this->preview($user, $this->csv("2026-12-05;25000\n", "tanggal;nominal\n"))
            ->assertRedirect(route('transactions.import'))->assertSessionHasErrors('csv');

        // file kosong / tanpa baris data
        $this->preview($user, $this->csv('', "tanggal;nominal;kategori;deskripsi\n"))->assertSessionHasErrors('csv');

        // bukan CSV
        $this->preview($user, UploadedFile::fake()->create('data.pdf', 10, 'application/pdf'))->assertSessionHasErrors('csv');

        // melebihi batas baris
        config(['sobihub.import.max_rows' => 2]);
        $this->preview($user, $this->csv(
            "2026-12-05;1000;;Makan & Konsumsi;qris;;A;\n2026-12-06;2000;;Makan & Konsumsi;qris;;B;\n2026-12-07;3000;;Makan & Konsumsi;qris;;C;\n"
        ))->assertSessionHasErrors('csv');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_category_must_match_the_given_pocket(): void
    {
        [$user] = $this->awardee();

        $this->preview($user, $this->csv("2026-12-05;25000;ukt;Makan & Konsumsi;qris;;A;\n"))
            ->assertOk()->assertSee('1 galat')->assertSee('0 valid');
    }

    public function test_import_pages_have_no_nested_forms(): void
    {
        [$user] = $this->awardee();
        $nested = '/<form[^>]*>(?:(?!<\/form>).)*<form/s';

        $this->assertSame(0, preg_match($nested, $this->actingAs($user)->get(route('transactions.import'))->getContent()));
        $this->assertSame(0, preg_match($nested, $this->preview($user, $this->csv("2026-12-05;25000;;Makan & Konsumsi;qris;;A;\n"))->getContent()));
    }
}
