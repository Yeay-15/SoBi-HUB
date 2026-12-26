<?php

namespace Tests\Feature;

use App\Models\Attachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class AttachmentAccessTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function attachmentFor($profile): Attachment
    {
        $tx = $this->expense($profile, 'living', '25000.00');
        Storage::disk('local')->put('attachments/receipts/test.pdf', '%PDF-1.4 test');

        return $tx->attachments()->create([
            'profile_id' => $profile->id, 'doc_slot' => 'receipt', 'file_path' => 'attachments/receipts/test.pdf',
            'original_name' => 'struk.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 13,
        ]);
    }

    public function test_guest_cannot_view_or_download_private_files(): void
    {
        [, $p] = $this->awardee();
        $a = $this->attachmentFor($p);

        $this->get(route('attachments.show', $a))->assertRedirect(route('login'));
        $this->get(route('attachments.download', $a))->assertRedirect(route('login'));
        $this->delete(route('attachments.destroy', $a))->assertRedirect(route('login'));
    }

    public function test_other_awardee_cannot_access_the_file(): void
    {
        [, $owner] = $this->awardee();
        [$intruder] = $this->awardee();
        $a = $this->attachmentFor($owner);

        $this->actingAs($intruder)->get(route('attachments.show', $a))->assertNotFound();
        $this->actingAs($intruder)->delete(route('attachments.destroy', $a))->assertNotFound();
    }

    public function test_owner_views_file_inline(): void
    {
        [$user, $p] = $this->awardee();
        $a = $this->attachmentFor($p);

        $response = $this->actingAs($user)->get(route('attachments.show', $a))->assertOk();
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_upload_goes_to_private_disk_with_uuid_name_and_toggles_receipt_status(): void
    {
        [$user, $p] = $this->awardee();
        $cat = $this->category();

        $this->actingAs($user)->post(route('transactions.store'), [
            'tx_date' => '2026-12-05', 'amount' => '35000', 'pocket' => 'living', 'category_id' => $cat->id,
            'payment_method' => 'qris', 'description' => 'Makan siang', 'receipt_status' => 'pending',
            'receipts' => [UploadedFile::fake()->create('struk.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('transactions.index'));

        $tx = $p->transactions()->firstOrFail();
        $attachment = $tx->attachments()->firstOrFail();

        $this->assertSame('attached', $tx->receipt_status->value);
        $this->assertMatchesRegularExpression('#^attachments/receipts/[0-9a-f-]{36}\.pdf$#', $attachment->file_path);
        Storage::disk('local')->assertExists($attachment->file_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // semua file dihapus => kembali pending
        $this->actingAs($user)->delete(route('attachments.destroy', $attachment))->assertRedirect();
        $this->assertSame('pending', $tx->refresh()->receipt_status->value);
        Storage::disk('local')->assertMissing($attachment->file_path);
    }

    public function test_disallowed_mime_type_is_rejected(): void
    {
        [$user] = $this->awardee();
        $cat = $this->category();

        $this->actingAs($user)->post(route('transactions.store'), [
            'tx_date' => '2026-12-05', 'amount' => '35000', 'pocket' => 'living', 'category_id' => $cat->id,
            'payment_method' => 'qris', 'description' => 'Uji',
            'receipts' => [UploadedFile::fake()->create('malware.exe', 10, 'application/x-msdownload')],
        ])->assertSessionHasErrors('receipts.0');
    }

    public function test_duplicate_transaction_triggers_warning(): void
    {
        [$user, $p] = $this->awardee();
        $cat = $this->category();
        $this->expense($p, 'living', '35000.00', '2026-12-05');

        $this->actingAs($user)->post(route('transactions.store'), [
            'tx_date' => '2026-12-05', 'amount' => '35000', 'pocket' => 'living', 'category_id' => $cat->id,
            'payment_method' => 'qris', 'description' => 'Makan siang',
        ])->assertRedirect(route('transactions.index'))->assertSessionHas('warning');

        $this->assertSame(2, $p->transactions()->count());
    }
}
