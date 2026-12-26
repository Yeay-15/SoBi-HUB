<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Services\BackupRestoreService;
use App\Services\BackupService;
use App\Services\DashboardChartService;
use App\Services\ReportDataService;
use App\Services\ReportExportService;
use App\Services\ReportXlsxService;
use App\Services\TransactionService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;
use ZipArchive;

/** Rincian belanja (opsional) per pengeluaran: total otomatis, grafik per item, laporan, backup/restore. */
class TransactionItemsTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    /** @var string[] */
    private array $tmp = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        foreach ($this->tmp as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    /** Struk Arifa Mart 16/12/2026: Rp 52.500 = 18.000 jajanan + 14.500 perlengkapan pribadi + 20.000 pewangi. */
    private function receiptItems(): array
    {
        $pribadi = (string) $this->category('Kebutuhan Pribadi')->id;
        $kos = (string) $this->category('Perlengkapan Kos')->id;

        return [
            ['name' => 'BengBeng 25g', 'quantity' => '2', 'unit' => 'pcs', 'unit_price' => '2500', 'category_id' => null],
            ['name' => 'ChokiChoki', 'quantity' => '2', 'unit_price' => '1000', 'category_id' => ''],
            ['name' => 'Gery Saluut', 'quantity' => '2', 'unit_price' => '500'],
            ['name' => 'Chocolatos', 'quantity' => '1', 'unit_price' => '1000'],
            ['name' => 'Dua Kelinci Deka', 'quantity' => '1', 'unit_price' => '1000'],
            ['name' => 'Giv Bar', 'quantity' => '1', 'unit_price' => '3000'],
            ['name' => 'Kacang Kulit', 'quantity' => '1', 'unit_price' => '5000'],
            ['name' => 'Gunting Kuku 777', 'quantity' => '1', 'unit_price' => '6500', 'category_id' => $pribadi],
            ['name' => 'Ciptadent 75gr', 'quantity' => '2', 'unit_price' => '4000', 'category_id' => $pribadi],
            ['name' => 'Glade Aer Lavender', 'quantity' => '1', 'unit' => 'klg', 'unit_price' => '20000', 'category_id' => $kos],
        ];
    }

    private function formData(array $extra = []): array
    {
        return array_merge([
            'tx_date' => '2026-12-16', 'pocket' => 'living', 'category_id' => $this->category()->id,
            'payment_method' => 'qris', 'merchant' => 'ARIFA MART', 'description' => 'Belanja bulanan',
            'receipt_status' => 'pending',
        ], $extra);
    }

    private function storeReceipt($profileUser, ?array $items = null)
    {
        return $this->actingAs($profileUser)->post(route('transactions.store'), $this->formData([
            'amount' => '1', // harus diabaikan: nominal = jumlah rincian
            'items' => $items ?? $this->receiptItems(),
        ]));
    }

    private function makeReceipt($p): Transaction
    {
        $items = array_map(fn ($i) => [
            'name' => $i['name'],
            'quantity' => Money::fromCents(Money::toCents($i['quantity'])),
            'unit' => $i['unit'] ?? null,
            'unit_price' => Money::fromCents(Money::toCents($i['unit_price'])),
            'line_total' => Money::fromCents(Money::lineTotal($i['quantity'], $i['unit_price'])),
            'category_id' => ($i['category_id'] ?? null) ?: null,
        ], $this->receiptItems());

        return app(TransactionService::class)->create($p, [
            'tx_date' => '2026-12-16', 'pocket' => 'living', 'category_id' => $this->category()->id,
            'payment_method' => 'qris', 'merchant' => 'ARIFA MART', 'description' => 'Belanja bulanan',
            'amount' => '52500.00', 'items' => $items,
        ]);
    }

    public function test_money_line_total_rounds_half_up_in_integer_cents(): void
    {
        $this->assertSame(500000, Money::lineTotal('2', '2500'));
        $this->assertSame(15000, Money::lineTotal('1.5', '100'));
        $this->assertSame(333, Money::lineTotal('0.33', '10.10')); // 3,333 -> 3,33
        $this->assertSame('1,5', Money::qty('1.50'));
        $this->assertSame('2', Money::qty('2.00'));
    }

    public function test_amount_is_summed_from_items_and_posted_amount_is_ignored(): void
    {
        [$user, $p] = $this->awardee();

        $this->storeReceipt($user)->assertSessionHasNoErrors()->assertRedirect(route('transactions.index'));

        $tx = $p->transactions()->firstOrFail();
        $this->assertSame('52500.00', $tx->amount);
        $this->assertCount(10, $tx->items);
        $this->assertSame('BengBeng 25g', $tx->items[0]->name);
        $this->assertSame('pcs', $tx->items[0]->unit);
        $this->assertNull($tx->items[1]->unit);
        $this->assertSame('5000.00', $tx->items[0]->line_total);
        $this->assertNull($tx->items[0]->category_id);
        $this->assertSame('52500.00', Money::fromCents($tx->items->sum(fn ($i) => Money::toCents($i->line_total))));
    }

    public function test_blank_item_rows_are_dropped_and_form_without_items_behaves_as_before(): void
    {
        [$user, $p] = $this->awardee();

        $this->actingAs($user)->post(route('transactions.store'), $this->formData([
            'amount' => '25000', 'items' => [['name' => '', 'quantity' => '', 'unit_price' => '', 'category_id' => '']],
        ]))->assertSessionHasNoErrors();

        $tx = $p->transactions()->firstOrFail();
        $this->assertSame('25000.00', $tx->amount);
        $this->assertCount(0, $tx->items);

        // tanpa rincian, nominal tetap wajib
        $this->actingAs($user)->post(route('transactions.store'), $this->formData())->assertSessionHasErrors('amount');
    }

    public function test_item_validation(): void
    {
        [$user] = $this->awardee();
        $ukt = $this->category('UKT / SPP', 'ukt');

        $this->storeReceipt($user, [['name' => 'Bensin', 'quantity' => '1', 'unit_price' => '10000', 'category_id' => (string) $ukt->id]])
            ->assertSessionHasErrors('items.0.category_id'); // kategori item beda pos dengan transaksi

        $this->storeReceipt($user, [['name' => '', 'quantity' => '1', 'unit_price' => '1000']])
            ->assertSessionHasErrors('items.0.name');

        $this->storeReceipt($user, [['name' => 'Gratis', 'quantity' => '1', 'unit_price' => '0']])
            ->assertSessionHasErrors('items'); // total harus > 0

        $this->storeReceipt($user, [['name' => 'X', 'quantity' => '0', 'unit_price' => '1000']])
            ->assertSessionHasErrors('items.0.quantity');

        $this->assertSame(0, Transaction::count());
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        [$user] = $this->awardee();

        $this->storeReceipt($user, [['name' => 'Beras', 'quantity' => '2 KG', 'unit_price' => '17500']])
            ->assertSessionHasErrors(['items.0.quantity' => 'Jumlah item harus berupa angka.']);

        $this->actingAs($user)->post(route('transactions.store'), $this->formData())
            ->assertSessionHasErrors(['amount' => 'Nominal wajib diisi.']);
    }

    public function test_update_replaces_items_and_removing_them_keeps_the_manual_amount(): void
    {
        [$user, $p] = $this->awardee();
        $this->storeReceipt($user);
        $tx = $p->transactions()->firstOrFail();

        $this->actingAs($user)->put(route('transactions.update', $tx), $this->formData([
            'items' => [['name' => 'Parkir', 'quantity' => '3', 'unit_price' => '2000']],
        ]))->assertSessionHasNoErrors();

        $tx->refresh();
        $this->assertSame('6000.00', $tx->amount);
        $this->assertSame(['Parkir'], $tx->items->pluck('name')->all());

        $this->actingAs($user)->put(route('transactions.update', $tx), $this->formData(['amount' => '9000']))
            ->assertSessionHasNoErrors();

        $tx->refresh();
        $this->assertSame('9000.00', $tx->amount);
        $this->assertCount(0, $tx->items);
        $this->assertSame(0, DB::table('transaction_items')->count());
    }

    public function test_changing_only_items_is_written_to_the_audit_log(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->makeReceipt($p);

        // jumlah tetap 52.500, tetapi susunan item berbeda
        $this->actingAs($user)->put(route('transactions.update', $tx), $this->formData([
            'items' => [['name' => 'Semua barang', 'quantity' => '1', 'unit_price' => '52500']],
        ]))->assertSessionHasNoErrors();

        $log = \App\Models\AuditLog::where('event', 'updated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertArrayHasKey('rincian', $log->details['changes'] ?? $log->details);
    }

    public function test_deleting_a_transaction_deletes_its_items(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->makeReceipt($p);

        $this->actingAs($user)->delete(route('transactions.destroy', $tx))->assertRedirect();

        $this->assertSame(0, DB::table('transaction_items')->count());
    }

    public function test_form_and_list_show_the_items(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->makeReceipt($p);

        $this->actingAs($user)->get(route('transactions.create'))->assertOk()->assertSee('Rincian belanja');
        $this->actingAs($user)->get(route('transactions.edit', $tx))->assertOk()->assertSee('Glade Aer Lavender');
        $this->actingAs($user)->get(route('transactions.index'))->assertOk()
            ->assertSee('10 item')->assertSee('Lihat rincian belanja')->assertSee('BengBeng 25g');
    }

    public function test_category_chart_uses_item_categories_and_keeps_plain_transactions_whole(): void
    {
        [, $p] = $this->awardee();
        $this->makeReceipt($p);
        $this->expense($p, 'living', '10000.00', '2026-12-10'); // tanpa rincian: kategori "Makan & Konsumsi" utuh

        $charts = app(DashboardChartService::class)->charts($p, Carbon::create(2026, 12, 20));
        $byName = collect($charts['categories'])->pluck('amount', 'name')->all();

        $this->assertSame('62500.00', $charts['categories_total']);
        $this->assertSame('28000.00', $byName['Makan & Konsumsi']);       // 18.000 (item) + 10.000 (polos)
        $this->assertSame('14500.00', $byName['Kebutuhan Pribadi']);
        $this->assertSame('20000.00', $byName['Perlengkapan Kos']);
        $this->assertSame(100, array_sum(array_column($charts['categories'], 'percent')));
    }

    public function test_report_rows_copy_text_csv_and_excel_include_items(): void
    {
        [, $p] = $this->awardee();
        $this->makeReceipt($p);
        $report = $p->reports()->create(['report_type' => 'monthly', 'year' => 2026, 'month' => 12]);

        $data = app(ReportDataService::class)->build($p, $report);
        $row = $data['finance']['living']['rows'][0];
        $this->assertSame('52500.00', $row['amount']);
        $this->assertCount(10, $row['items']);
        $this->assertSame('Kebutuhan Pribadi', $row['items'][7]['category']);
        $this->assertSame('Makan & Konsumsi', $row['items'][0]['category']); // ikut kategori transaksi

        $export = app(ReportExportService::class);

        $text = $export->copyText($data, []);
        $this->assertStringContainsString('- BengBeng 25g (2 pcs x Rp 2.500) = Rp 5.000', $text);
        $this->assertStringContainsString('- Gunting Kuku 777 (1 x Rp 6.500) = Rp 6.500 [Kebutuhan Pribadi]', $text);

        $csv = $export->csvFiles($data)['00_Rincian_Biaya_Hidup.csv'];
        $this->assertStringContainsString('"Jumlah Item","Satuan","Harga Satuan","Subtotal Item"', $csv); // fputcsv mengutip sel berspasi
        $this->assertStringContainsString('   - Glade Aer Lavender', $csv);
        $this->assertStringContainsString(',1,klg,20000.00,20000.00', $csv); // jumlah, harga satuan, subtotal item

        $xlsx = app(ReportXlsxService::class);
        if (! $xlsx->available()) {
            $this->markTestSkipped('phpoffice/phpspreadsheet belum terpasang.');
        }

        $path = $this->tmp[] = $xlsx->build($data);
        $ws = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getSheetByName('Rincian Biaya Hidup');

        $this->assertSame('Subtotal Item', $ws->getCell('K1')->getValue());
        $this->assertEquals(52500, $ws->getCell('F2')->getValue());
        $this->assertSame('   - BengBeng 25g', $ws->getCell('D3')->getValue());
        $this->assertEquals(5000, $ws->getCell('K3')->getValue());
        $this->assertSame(1, $ws->getRowDimension(3)->getOutlineLevel()); // item = grup yang bisa dilipat
        $this->assertSame(0, $ws->getRowDimension(2)->getOutlineLevel());

        $nominal = 0;
        for ($r = 2; $r <= $ws->getHighestRow(); $r++) {
            $nominal += (float) $ws->getCell('F'.$r)->getValue();
        }
        $this->assertEquals(52500, $nominal); // kolom Nominal tidak terhitung dobel
    }

    public function test_reports_without_items_keep_the_original_columns_and_old_snapshots_render(): void
    {
        [$user, $p] = $this->awardee();
        $this->expense($p, 'living', '50000', '2026-12-05');
        $report = $p->reports()->create(['report_type' => 'monthly', 'year' => 2026, 'month' => 12]);

        $data = app(ReportDataService::class)->build($p, $report);
        $csv = app(ReportExportService::class)->csvFiles($data)['00_Rincian_Biaya_Hidup.csv'];
        $this->assertStringNotContainsString('Subtotal Item', $csv);

        // snapshot lama (sebelum fitur ini) tidak punya kunci "items" di barisnya
        unset($data['finance']['living']['rows'][0]['items']);
        $this->assertStringContainsString('Uji living', app(ReportExportService::class)->copyText($data, []));

        $this->actingAs($user)->get(route('reports.show', $report))->assertOk();
    }

    public function test_backup_and_restore_roundtrip_keeps_items(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ext-zip tidak tersedia.');
        }

        [, $p] = $this->awardee();
        $tx = $this->makeReceipt($p);
        $expected = $tx->items->map(fn ($i) => $i->only(['name', 'quantity', 'unit_price', 'line_total', 'category_id']))->all();

        $zipPath = $this->tmp[] = app(BackupService::class)->build($p)['path'];

        $zip = new ZipArchive;
        $zip->open($zipPath);
        $rows = json_decode($zip->getFromName('data/transaction_items.json'), true);
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $zip->close();

        $this->assertCount(10, $rows);
        $this->assertSame('5000.00', $rows[0]['line_total']); // desimal dipaksa string "x.xx"
        $this->assertSame(10, $manifest['tables']['transaction_items']);

        // ubah data setelah backup, lalu pulihkan
        $tx->items()->delete();
        $tx->items()->create(['name' => 'Sisa', 'quantity' => '1', 'unit_price' => '1', 'line_total' => '1']);

        $summary = app(BackupRestoreService::class)->restore($zipPath, $p);

        $this->assertSame(10, $summary['backup']['transaction_items']);
        $restored = Transaction::findOrFail($tx->id)->items->map(fn ($i) => $i->only(['name', 'quantity', 'unit_price', 'line_total', 'category_id']))->all();
        $this->assertSame($expected, $restored);
        $this->assertSame('52500.00', Transaction::findOrFail($tx->id)->amount);
    }

    public function test_backup_made_before_this_feature_still_restores(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ext-zip tidak tersedia.');
        }

        [, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000', '2026-12-05');
        $zipPath = $this->tmp[] = app(BackupService::class)->build($p)['path'];

        $old = $this->tmp[] = tempnam(sys_get_temp_dir(), 'sobihub-old-');
        copy($zipPath, $old);
        $zip = new ZipArchive;
        $zip->open($old);
        $zip->deleteName('data/transaction_items.json'); // backup lama tidak punya berkas ini
        $zip->close();

        $summary = app(BackupRestoreService::class)->restore($old, $p);

        $this->assertSame(0, $summary['backup']['transaction_items']);
        $this->assertSame('50000.00', Transaction::findOrFail($tx->id)->amount);
    }
}
