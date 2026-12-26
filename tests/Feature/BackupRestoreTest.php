<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Transaction;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;
use ZipArchive;

class BackupRestoreTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    /** @var string[] */
    private array $tmp = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ext-zip tidak tersedia.');
        }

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

    private function backup($profile): string
    {
        return $this->tmp[] = app(BackupService::class)->build($profile)['path'];
    }

    private function upload(string $path): UploadedFile
    {
        return new UploadedFile($path, 'backup.zip', 'application/zip', null, true);
    }

    private function preview($user, string $zip)
    {
        return $this->actingAs($user)->post(route('restore.preview'), ['backup' => $this->upload($zip)]);
    }

    private function token($response): string
    {
        $this->assertSame(1, preg_match('/name="token" value="([A-Za-z0-9]{40})"/', $response->getContent(), $m), 'Token pratinjau tidak ditemukan');

        return $m[1];
    }

    private function confirm($user, string $token, string $word = 'PULIHKAN')
    {
        return $this->actingAs($user)->post(route('restore.store'), ['token' => $token, 'confirm' => $word]);
    }

    /** Salin ZIP lalu ubah isinya lewat $fn(ZipArchive). */
    private function tamper(string $zip, callable $fn): string
    {
        $copy = $this->tmp[] = tempnam(sys_get_temp_dir(), 'sobihub-tamper-');
        copy($zip, $copy);
        $z = new ZipArchive;
        $this->assertTrue($z->open($copy) === true);
        $fn($z);
        $z->close();

        return $copy;
    }

    private function attach($owner, $profile, string $path, string $content): Attachment
    {
        Storage::disk('local')->put($path, $content);

        return $owner->attachments()->create([
            'profile_id' => $profile->id, 'doc_slot' => 'receipt', 'file_path' => $path,
            'original_name' => basename($path), 'mime_type' => 'image/jpeg', 'size_bytes' => strlen($content),
        ]);
    }

    private function restoreError(): string
    {
        return (string) session('errors')?->first('restore');
    }

    public function test_guest_cannot_preview_or_restore(): void
    {
        $this->post(route('restore.preview'))->assertRedirect(route('login'));
        $this->post(route('restore.store'))->assertRedirect(route('login'));
    }

    public function test_preview_validates_and_shows_counts_without_changing_anything(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $this->attach($tx, $p, 'attachments/receipts/aaaa.jpg', 'isi-struk');
        $zip = $this->backup($p);

        $this->expense($p, 'living', '1000.00', '2026-12-09'); // dibuat sesudah backup

        $this->preview($user, $zip)->assertOk()->assertSee('Setelah pemulihan')->assertSee('lulus pemeriksaan');

        $this->assertSame(2, Transaction::where('profile_id', $p->id)->count());
        $this->assertSame(0, AuditLog::where('event', 'restore')->count());
    }

    public function test_full_restore_replaces_profile_data_and_files_but_not_other_profiles(): void
    {
        [$user, $p] = $this->awardee();
        [, $other] = $this->awardee();
        $otherTx = $this->expense($other, 'living', '99999.00');

        $d = $this->disbursement($p, 'living', '12000000.00');
        $tx1 = $this->expense($p, 'living', '50000.00', '2026-12-05');
        $tx2 = $this->expense($p, 'living', '75000.00', '2026-12-06');
        $att = $this->attach($tx1, $p, 'attachments/receipts/aaaa.jpg', 'isi-struk');
        $record = $p->academicRecords()->create(['semester_no' => 3, 'academic_year' => '2025/2026', 'status' => 'aktif', 'ipk' => '3.40']);
        $activity = $p->activities()->create(['type' => 'org', 'title' => 'Panitia', 'start_date' => '2026-12-01', 'progress_status' => 'selesai']);
        $snapshot = json_encode(['attachments' => [$att->id]]);
        $reportId = DB::table('reports')->insertGetId([
            'profile_id' => $p->id, 'report_type' => 'monthly', 'year' => 2026, 'month' => 12, 'status' => 'submitted',
            'snapshot_json' => $snapshot, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $allocations = DB::table('monthly_allocations')->count();
        $this->assertGreaterThan(0, $allocations);

        $zip = $this->backup($p);

        // ── kerusakan sesudah backup ──
        $tx2->delete();
        DB::table('transactions')->where('id', $tx1->id)->update(['amount' => '1.00']);
        $extra = $this->expense($p, 'living', '999.00', '2026-12-07');
        $this->attach($extra, $p, 'attachments/receipts/bbbb.jpg', 'sampah');
        Storage::disk('local')->delete('attachments/receipts/aaaa.jpg');
        DB::table('monthly_allocations')->delete();
        $record->delete();
        DB::table('reports')->where('id', $reportId)->delete();

        $token = $this->token($this->preview($user, $zip));
        $this->confirm($user, $token)->assertRedirect(route('dashboard'))->assertSessionHas('status');

        $this->assertEquals(
            [$tx1->id => '50000.00', $tx2->id => '75000.00'],
            Transaction::where('profile_id', $p->id)->pluck('amount', 'id')->all()
        );
        $this->assertNull(Transaction::find($extra->id));
        $this->assertSame($allocations, DB::table('monthly_allocations')->count());
        $this->assertNotNull(AcademicRecord::find($record->id));
        $this->assertNotNull(Activity::find($activity->id));
        $this->assertNotNull(DB::table('funding_disbursements')->find($d->id));

        // lampiran: id sama, file kembali, file sampah terhapus
        $restored = Attachment::find($att->id);
        $this->assertNotNull($restored);
        $this->assertSame('aaaa.jpg', $restored->original_name);
        $this->assertSame('isi-struk', Storage::disk('local')->get('attachments/receipts/aaaa.jpg'));
        Storage::disk('local')->assertMissing('attachments/receipts/bbbb.jpg');
        $this->assertSame(1, Attachment::where('profile_id', $p->id)->count());

        // snapshot laporan beku tetap menunjuk id lampiran yang sama
        $this->assertSame($snapshot, DB::table('reports')->where('id', $reportId)->value('snapshot_json'));

        // profil lain tak tersentuh; log dipertahankan + satu entri restore; ZIP sementara dibuang
        $this->assertSame('99999.00', Transaction::find($otherTx->id)->amount);
        $this->assertSame(1, AuditLog::where('profile_id', $p->id)->where('event', 'restore')->count());
        $this->assertGreaterThan(0, AuditLog::where('profile_id', $p->id)->where('event', 'created')->count());
        $this->assertSame([], Storage::disk('local')->files('restore-tmp/'.$p->id));
    }

    public function test_wrong_confirmation_word_changes_nothing(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $zip = $this->backup($p);
        $tx->delete();

        $token = $this->token($this->preview($user, $zip));
        $this->confirm($user, $token, 'pulihkan')->assertSessionHasErrors('confirm');
        $this->confirm($user, $token, 'ya')->assertSessionHasErrors('confirm');

        $this->assertSame(0, Transaction::where('profile_id', $p->id)->count());
        $this->confirm($user, $token)->assertRedirect(route('dashboard')); // token masih berlaku
        $this->assertSame(1, Transaction::where('profile_id', $p->id)->count());
    }

    public function test_confirm_token_is_single_use_and_not_shared_between_profiles(): void
    {
        [$user, $p] = $this->awardee();
        [$intruder] = $this->awardee();
        $this->expense($p, 'living', '50000.00');
        $zip = $this->backup($p);

        $token = $this->token($this->preview($user, $zip));
        $this->confirm($intruder, $token)->assertSessionHasErrors('restore');

        $this->confirm($user, $token)->assertRedirect(route('dashboard'));
        $this->confirm($user, $token)->assertRedirect(route('settings.edit'))->assertSessionHasErrors('restore');
    }

    public function test_backup_of_another_profile_is_rejected(): void
    {
        [, $a] = $this->awardee();
        [$userB, $b] = $this->awardee();
        $this->expense($a, 'living', '50000.00');
        $zip = $this->backup($a);

        $this->preview($userB, $zip)->assertRedirect(route('settings.edit'))->assertSessionHasErrors('restore');
        $this->assertStringContainsString('milik profil lain', $this->restoreError());
        $this->assertSame([], Storage::disk('local')->files('restore-tmp/'.$b->id));
    }

    public function test_tampered_file_fails_checksum_and_nothing_is_changed(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $this->attach($tx, $p, 'attachments/receipts/aaaa.jpg', 'isi-struk');
        $zip = $this->backup($p);

        $bad = $this->tamper($zip, fn (ZipArchive $z) => $z->addFromString('files/attachments/receipts/aaaa.jpg', 'dirusak'));

        $this->preview($user, $bad)->assertSessionHasErrors('restore');
        $this->assertStringContainsString('checksum', $this->restoreError());
        $this->assertSame('isi-struk', Storage::disk('local')->get('attachments/receipts/aaaa.jpg'));
    }

    public function test_untrusted_attachment_fields_are_rejected(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $this->attach($tx, $p, 'attachments/receipts/aaaa.jpg', 'isi-struk');
        $zip = $this->backup($p);

        $cases = [
            'pemilik' => ['attachable_type' => 'App\\Models\\User'],
            'path' => ['file_path' => '../../.env'],
            'path-ekstensi' => ['file_path' => 'attachments/receipts/shell.php'],
            'mime' => ['mime_type' => 'text/html'],
            'slot' => ['doc_slot' => 'bukan-slot'],
        ];

        foreach ($cases as $label => $changes) {
            $bad = $this->tamper($zip, function (ZipArchive $z) use ($changes) {
                $rows = json_decode($z->getFromName('data/attachments.json'), true);
                $rows[0] = array_merge($rows[0], $changes);
                $z->addFromString('data/attachments.json', json_encode($rows));
            });

            $this->preview($user, $bad)->assertSessionHasErrors('restore', null, 'default');
            $this->assertNotSame('', $this->restoreError(), "Kasus {$label} seharusnya ditolak");
        }

        $this->assertSame(1, Attachment::where('profile_id', $p->id)->count());
    }

    public function test_ids_used_by_another_profile_block_the_restore(): void
    {
        [$user, $p] = $this->awardee();
        [, $other] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $zip = $this->backup($p);

        $tx->delete();
        $theirs = $this->expense($other, 'living', '123.00');
        DB::table('transactions')->where('id', $theirs->id)->update(['id' => $tx->id]); // paksa bentrok id

        $this->preview($user, $zip)->assertSessionHasErrors('restore');
        $this->assertStringContainsString('profil lain', $this->restoreError());
        $this->assertSame('123.00', Transaction::find($tx->id)->amount);
    }

    public function test_non_zip_and_foreign_zip_files_are_rejected(): void
    {
        [$user] = $this->awardee();

        $this->actingAs($user)->post(route('restore.preview'), [
            'backup' => UploadedFile::fake()->createWithContent('backup.zip', 'ini bukan zip'),
        ])->assertSessionHasErrors();

        $path = $this->tmp[] = tempnam(sys_get_temp_dir(), 'sobihub-foreign-');
        $z = new ZipArchive;
        $z->open($path, ZipArchive::OVERWRITE);
        $z->addFromString('foo.txt', 'bukan backup');
        $z->close();

        $this->preview($user, $path)->assertSessionHasErrors('restore');
        $this->assertStringContainsString('manifest.json', $this->restoreError());
    }

    public function test_settings_page_offers_the_restore_form_without_nested_forms(): void
    {
        [$user] = $this->awardee();

        $html = $this->actingAs($user)->get(route('settings.edit'))->assertOk()->assertSee('Pulihkan dari backup')->getContent();

        $this->assertSame(0, preg_match('/<form[^>]*>(?:(?!<\/form>).)*<form/s', $html), 'Ditemukan <form> bersarang');
    }
}
