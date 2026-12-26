<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    private ?string $zipPath = null;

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
        if ($this->zipPath && is_file($this->zipPath)) {
            @unlink($this->zipPath);
        }

        parent::tearDown();
    }

    private function backupZip($user): ZipArchive
    {
        $response = $this->actingAs($user)->post(route('backup.download'))->assertOk();
        $this->zipPath = $response->baseResponse->getFile()->getPathname();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($this->zipPath) === true);

        return $zip;
    }

    public function test_backup_contains_own_data_files_manifest_and_checksums_but_not_users(): void
    {
        [$user, $p] = $this->awardee();
        [, $other] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $this->expense($other, 'living', '99999.00');

        Storage::disk('local')->put('attachments/receipts/a.jpg', 'isi-struk');
        $tx->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'receipt', 'file_path' => 'attachments/receipts/a.jpg',
            'original_name' => 'a.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 9,
        ]);

        $zip = $this->backupZip($user);

        foreach (['manifest.json', 'checksums.sha256', 'BACA-SAYA.txt', 'data/transactions.json', 'data/attachments.json', 'files/attachments/receipts/a.jpg'] as $entry) {
            $this->assertNotFalse($zip->locateName($entry), "Entri {$entry} tidak ada di ZIP");
        }
        $this->assertFalse($zip->locateName('data/users.json'));

        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $this->assertSame(1, $manifest['tables']['transactions']);
        $this->assertSame(1, $manifest['files']['count']);
        $this->assertSame([], $manifest['files']['missing']);
        $this->assertSame($p->id, $manifest['profile']['id']);

        $transactions = $zip->getFromName('data/transactions.json');
        $this->assertStringContainsString('"50000.00"', $transactions); // desimal tetap string
        $this->assertStringNotContainsString('99999', $transactions);   // data profil lain tidak ikut

        $this->assertStringContainsString(hash('sha256', 'isi-struk').'  files/attachments/receipts/a.jpg', $zip->getFromName('checksums.sha256'));
        $this->assertSame('isi-struk', $zip->getFromName('files/attachments/receipts/a.jpg'));
        $zip->close();
    }

    public function test_missing_physical_file_is_listed_in_manifest_instead_of_failing(): void
    {
        [$user, $p] = $this->awardee();
        $tx = $this->expense($p, 'living', '50000.00');
        $tx->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'receipt', 'file_path' => 'attachments/receipts/hilang.jpg',
            'original_name' => 'hilang.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1,
        ]);

        $zip = $this->backupZip($user);
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $zip->close();

        $this->assertSame(['attachments/receipts/hilang.jpg'], $manifest['files']['missing']);
        $this->assertSame(0, $manifest['files']['count']);
    }

    public function test_backup_is_recorded_in_the_audit_log(): void
    {
        [$user, $p] = $this->awardee();
        $this->expense($p, 'living', '50000.00');

        $this->backupZip($user)->close();

        $log = AuditLog::where('profile_id', $p->id)->where('event', 'backup')->first();
        $this->assertNotNull($log);
        $this->assertSame(0, $log->details['file']); // tidak ada lampiran di skenario ini
        $this->assertGreaterThan(0, $log->details['baris']);
    }

    public function test_guest_cannot_download_a_backup(): void
    {
        $this->post(route('backup.download'))->assertRedirect(route('login'));
    }
}
