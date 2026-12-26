<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use CreatesAwardee, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'type' => 'aksi_sobi', 'title' => 'Bersih Pantai', 'organizer' => 'Sobat Bumi UNIMAL', 'role' => 'ketua',
            'start_date' => '2026-12-10', 'end_date' => '2026-12-10', 'location' => 'Lhokseumawe',
            'progress_status' => 'selesai', 'summary' => 'Mengumpulkan 40 kg sampah.',
        ], $override);
    }

    public function test_store_saves_per_file_slot_caption_and_sobi_flag(): void
    {
        [$user, $p] = $this->awardee();

        $this->actingAs($user)->post(route('activities.store'), $this->payload() + [
            'files' => [0 => UploadedFile::fake()->create('foto.jpg', 80, 'image/jpeg'), 2 => UploadedFile::fake()->create('sertif.pdf', 80, 'application/pdf')],
            'slots' => [0 => 'photo', 2 => 'certificate'],
            'captions' => [0 => 'Foto bersama relawan', 2 => ''],
            'sobi' => [0 => '1'],
        ])->assertRedirect(route('activities.index'));

        $activity = $p->activities()->firstOrFail();
        $photo = $activity->attachments->firstWhere('doc_slot.value', 'photo');
        $cert = $activity->attachments->firstWhere('doc_slot.value', 'certificate');

        $this->assertSame('Foto bersama relawan', $photo->caption);
        $this->assertTrue($photo->has_sobi_attribute);
        $this->assertNull($cert->caption);
        $this->assertFalse($cert->has_sobi_attribute);
    }

    public function test_validation(): void
    {
        [$user] = $this->awardee();

        $this->actingAs($user)->post(route('activities.store'), $this->payload(['type' => 'nonsense']))->assertSessionHasErrors('type');
        $this->actingAs($user)->post(route('activities.store'), $this->payload(['end_date' => '2026-12-01']))->assertSessionHasErrors('end_date');
        $this->actingAs($user)->post(route('activities.store'), $this->payload(['title' => '']))->assertSessionHasErrors('title');
    }

    public function test_attachment_meta_can_be_edited_by_owner_only(): void
    {
        [$user, $p] = $this->awardee();
        [$intruder] = $this->awardee();
        $activity = $p->activities()->create($this->payload());
        $a = $activity->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'photo', 'file_path' => 'attachments/activities/a.jpg',
            'original_name' => 'a.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1,
        ]);

        $this->actingAs($intruder)->patch(route('attachments.update', $a), ['caption' => 'x'])->assertNotFound();

        $this->actingAs($user)->patch(route('attachments.update', $a), ['caption' => 'Baru', 'has_sobi_attribute' => '1'])->assertRedirect();
        $this->assertSame('Baru', $a->refresh()->caption);
        $this->assertTrue($a->has_sobi_attribute);

        $this->actingAs($user)->patch(route('attachments.update', $a), ['caption' => 'Baru'])->assertRedirect();
        $this->assertFalse($a->refresh()->has_sobi_attribute); // checkbox tidak dikirim => false
    }

    public function test_index_filters_by_type_and_isolates_users(): void
    {
        [$user, $p] = $this->awardee();
        [, $other] = $this->awardee();
        $p->activities()->create($this->payload(['title' => 'Aksi A']));
        $p->activities()->create($this->payload(['title' => 'Lomba B', 'type' => 'achievement']));
        $other->activities()->create($this->payload(['title' => 'Milik Orang Lain']));

        $this->actingAs($user)->get(route('activities.index', ['type' => 'aksi_sobi']))
            ->assertOk()->assertSee('Aksi A')->assertDontSee('Lomba B')->assertDontSee('Milik Orang Lain');
    }

    public function test_other_user_cannot_edit_or_delete(): void
    {
        [, $p] = $this->awardee();
        [$intruder] = $this->awardee();
        $activity = $p->activities()->create($this->payload());

        $this->actingAs($intruder)->get(route('activities.edit', $activity))->assertNotFound();
        $this->actingAs($intruder)->put(route('activities.update', $activity), $this->payload())->assertNotFound();
        $this->actingAs($intruder)->delete(route('activities.destroy', $activity))->assertNotFound();
    }
}
