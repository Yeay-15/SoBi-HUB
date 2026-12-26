<?php

namespace Tests\Feature;

use App\Models\Attachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class OrphanFilesTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** Taruh file di disk lalu mundurkan waktu ubahnya $minutesAgo menit. */
    private function putFile(string $path, int $minutesAgo = 600): void
    {
        Storage::disk('local')->put($path, 'isi');
        touch(Storage::disk('local')->path($path), time() - $minutesAgo * 60);
    }

    private function attachTo($tx, string $path): Attachment
    {
        return $tx->attachments()->create([
            'profile_id' => $tx->profile_id, 'doc_slot' => 'receipt', 'file_path' => $path,
            'original_name' => 'struk.png', 'mime_type' => 'image/png', 'size_bytes' => 3,
        ]);
    }

    public function test_report_only_mode_lists_orphans_and_deletes_nothing(): void
    {
        [, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $this->putFile('attachments/receipts/kept.png');
        $this->attachTo($tx, 'attachments/receipts/kept.png');
        $this->putFile('attachments/receipts/stray.png');

        $this->assertSame(0, Artisan::call('sobihub:orphans'));
        $out = Artisan::output();

        $this->assertStringContainsString('attachments/receipts/stray.png', $out);
        $this->assertStringNotContainsString('attachments/receipts/kept.png', $out);
        Storage::disk('local')->assertExists('attachments/receipts/stray.png');
        Storage::disk('local')->assertExists('attachments/receipts/kept.png');
    }

    public function test_delete_removes_only_old_unreferenced_files_under_attachments(): void
    {
        [, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $this->putFile('attachments/receipts/kept.png');
        $this->attachTo($tx, 'attachments/receipts/kept.png');
        $this->putFile('attachments/receipts/old-stray.png', 600);
        $this->putFile('attachments/receipts/fresh-stray.png', 5);   // unggahan yang mungkin sedang berjalan
        $this->putFile('restore-tmp/1/token.zip', 600);               // di luar attachments/: tak disentuh
        $this->putFile('other/readme.txt', 600);

        $this->artisan('sobihub:orphans', ['--delete' => true])->assertSuccessful();

        Storage::disk('local')->assertMissing('attachments/receipts/old-stray.png');
        Storage::disk('local')->assertExists('attachments/receipts/fresh-stray.png');
        Storage::disk('local')->assertExists('attachments/receipts/kept.png');
        Storage::disk('local')->assertExists('restore-tmp/1/token.zip');
        Storage::disk('local')->assertExists('other/readme.txt');
    }

    public function test_min_age_option_controls_the_cutoff_and_is_validated(): void
    {
        $this->putFile('attachments/receipts/recent.png', 5);

        $this->artisan('sobihub:orphans', ['--delete' => true, '--min-age' => 0])->assertSuccessful();
        Storage::disk('local')->assertMissing('attachments/receipts/recent.png');

        $this->artisan('sobihub:orphans', ['--min-age' => 'abc'])->assertFailed();
    }

    public function test_rows_without_file_or_parent_are_reported_but_never_changed(): void
    {
        [, $p] = $this->awardee();
        $withoutFile = $this->expense($p, 'living', '10000.00');
        $this->attachTo($withoutFile, 'attachments/receipts/hilang.png');   // file fisik tidak ada

        $parentGone = $this->expense($p, 'living', '20000.00');
        $this->putFile('attachments/receipts/yatim-induk.png');
        $row = $this->attachTo($parentGone, 'attachments/receipts/yatim-induk.png');
        DB::table('transactions')->where('id', $parentGone->id)->delete(); // query builder: tanpa event model

        $this->assertSame(0, Artisan::call('sobihub:orphans', ['--delete' => true]));

        $out = Artisan::output();
        $this->assertStringContainsString('attachments/receipts/hilang.png', $out);
        $this->assertStringContainsString('attachments/receipts/yatim-induk.png', $out);
        $this->assertSame(2, Attachment::count());
        Storage::disk('local')->assertExists('attachments/receipts/yatim-induk.png'); // masih dirujuk baris DB
        $this->assertNotNull(Attachment::find($row->id));
    }

    public function test_delete_files_refuses_paths_outside_attachments(): void
    {
        $this->putFile('restore-tmp/1/x.zip');
        $this->putFile('attachments/receipts/ok.png');

        $deleted = app(\App\Services\OrphanFileService::class)->deleteFiles([
            'restore-tmp/1/x.zip', 'attachments/../restore-tmp/1/x.zip', 'attachments/receipts/ok.png',
        ]);

        $this->assertSame(1, $deleted);
        Storage::disk('local')->assertExists('restore-tmp/1/x.zip');
        Storage::disk('local')->assertMissing('attachments/receipts/ok.png');
    }
}
