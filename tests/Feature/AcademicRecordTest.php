<?php

namespace Tests\Feature;

use App\Enums\GpaStatus;
use App\Models\AcademicRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAwardee;
use Tests\TestCase;

class AcademicRecordTest extends TestCase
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
            'semester_no' => 3, 'academic_year' => '2025/2026', 'status' => 'aktif',
            'sks' => 20, 'ips' => '3.60', 'ipk' => '3.55', 'is_transition_month' => 0,
        ], $override);
    }

    public function test_gpa_status_follows_configurable_threshold(): void
    {
        $r = new AcademicRecord;
        foreach ([['3.50', GpaStatus::Safe], ['3.20', GpaStatus::Safe], ['3.10', GpaStatus::Warning], ['3.00', GpaStatus::Warning],
            ['2.99', GpaStatus::Below], [null, null]] as [$ipk, $expected]) {
            $r->ipk = $ipk;
            $this->assertSame($expected, $r->gpaStatus('3.00'), "IPK {$ipk}");
        }

        $r->ipk = '3.30';
        $this->assertSame(GpaStatus::Warning, $r->gpaStatus('3.25')); // ambang diubah => status ikut berubah
    }

    public function test_period_date_maps_semester_to_calendar(): void
    {
        $odd = new AcademicRecord(['semester_no' => 3, 'academic_year' => '2025/2026']);
        $even = new AcademicRecord(['semester_no' => 4, 'academic_year' => '2025/2026']);

        $this->assertSame('2025-09-01', $odd->periodDate()->toDateString());
        $this->assertSame('2026-02-01', $even->periodDate()->toDateString());
    }

    public function test_store_saves_record_and_documents_in_explicit_slots(): void
    {
        [$user, $p] = $this->awardee();

        $this->actingAs($user)->post(route('academic.store'), $this->payload() + ['docs' => [
            'krs' => [UploadedFile::fake()->create('krs.pdf', 50, 'application/pdf')],
            'khs' => [UploadedFile::fake()->create('khs.pdf', 50, 'application/pdf')],
            'uktbill' => [UploadedFile::fake()->create('ukt.pdf', 50, 'application/pdf')],
        ]])->assertRedirect(route('academic.index'));

        $record = $p->academicRecords()->firstOrFail();
        $this->assertEqualsCanonicalizing(['krs', 'khs', 'uktbill'], $record->attachments->pluck('doc_slot')->map->value->all());
        foreach ($record->attachments as $a) {
            Storage::disk('local')->assertExists($a->file_path);
        }
    }

    public function test_validation_rejects_duplicate_semester_and_bad_year(): void
    {
        [$user, $p] = $this->awardee();
        $p->academicRecords()->create($this->payload());

        $this->actingAs($user)->post(route('academic.store'), $this->payload())->assertSessionHasErrors('semester_no');
        $this->actingAs($user)->post(route('academic.store'), $this->payload(['semester_no' => 4, 'academic_year' => '2025/2027']))
            ->assertSessionHasErrors('academic_year');
        $this->actingAs($user)->post(route('academic.store'), $this->payload(['semester_no' => 5, 'ipk' => '4.50']))
            ->assertSessionHasErrors('ipk');
    }

    public function test_update_keeps_own_semester_number_and_other_user_gets_404(): void
    {
        [$user, $p] = $this->awardee();
        [$intruder] = $this->awardee();
        $record = $p->academicRecords()->create($this->payload());

        $this->actingAs($user)->put(route('academic.update', $record), $this->payload(['ipk' => '3.70']))
            ->assertRedirect(route('academic.index'));
        $this->assertSame('3.70', $record->refresh()->ipk);

        $this->actingAs($intruder)->get(route('academic.edit', $record))->assertNotFound();
        $this->actingAs($intruder)->delete(route('academic.destroy', $record))->assertNotFound();
    }

    public function test_destroy_removes_files_from_disk(): void
    {
        [$user, $p] = $this->awardee();
        $record = $p->academicRecords()->create($this->payload());
        Storage::disk('local')->put('attachments/academic/x.pdf', 'x');
        $record->attachments()->create([
            'profile_id' => $p->id, 'doc_slot' => 'krs', 'file_path' => 'attachments/academic/x.pdf',
            'original_name' => 'krs.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1,
        ]);

        $this->actingAs($user)->delete(route('academic.destroy', $record))->assertRedirect();

        $this->assertDatabaseCount('attachments', 0);
        Storage::disk('local')->assertMissing('attachments/academic/x.pdf');
    }

    public function test_form_with_term_and_year_computes_semester_no_from_nearest_record(): void
    {
        [$user, $p] = $this->awardee();
        $p->academicRecords()->create(['semester_no' => 5, 'semester_term' => 'ganjil', 'academic_year' => '2026/2027', 'status' => 'aktif']);

        $this->actingAs($user)->post(route('academic.store'), [
            'semester_term' => 'genap', 'academic_year_start' => 2026, 'status' => 'aktif',
        ])->assertRedirect();

        $new = $p->academicRecords()->where('semester_term', 'genap')->firstOrFail();
        $this->assertSame(6, $new->semester_no);
        $this->assertSame('2026/2027', $new->academic_year);
        $this->assertSame('Genap 2026/2027', $new->periodLabel());

        // Ganjil 2025/2026 = dua semester sebelumnya
        $this->actingAs($user)->post(route('academic.store'), [
            'semester_term' => 'ganjil', 'academic_year_start' => 2025, 'status' => 'aktif',
        ])->assertRedirect();
        $this->assertSame(3, $p->academicRecords()->where('academic_year', '2025/2026')->value('semester_no'));
    }

    public function test_same_term_and_year_cannot_be_recorded_twice_and_parity_must_match(): void
    {
        [$user, $p] = $this->awardee();
        $p->academicRecords()->create(['semester_no' => 5, 'semester_term' => 'ganjil', 'academic_year' => '2026/2027', 'status' => 'aktif']);

        $this->actingAs($user)->post(route('academic.store'), [
            'semester_term' => 'ganjil', 'academic_year_start' => 2026, 'status' => 'aktif',
        ])->assertSessionHasErrors('semester_term');

        $this->actingAs($user)->post(route('academic.store'), [
            'semester_term' => 'genap', 'academic_year_start' => 2026, 'semester_no' => 7, 'status' => 'aktif',
        ])->assertSessionHasErrors('semester_no');
    }

    public function test_start_date_overrides_default_period_date(): void
    {
        $r = new AcademicRecord(['semester_no' => 4, 'semester_term' => 'genap', 'academic_year' => '2026/2027']);
        $this->assertSame('2027-02-01', $r->periodDate()->toDateString());

        $r->start_date = '2027-03-08';
        $this->assertSame('2027-03-08', $r->periodDate()->toDateString());
        $this->assertSame('2027-02-01', $r->defaultPeriodDate()->toDateString());
    }

    public function test_start_date_must_fall_inside_the_term_window(): void
    {
        [$user, $p] = $this->awardee();
        $base = ['semester_term' => 'genap', 'academic_year_start' => 2025, 'semester_no' => 4, 'status' => 'aktif'];

        // 30 Maret 2025 jatuh sebelum tahun akademik 2025/2026 dimulai
        $this->actingAs($user)->post(route('academic.store'), $base + ['start_date' => '2025-03-30'])
            ->assertSessionHasErrors('start_date');
        // Genap 2025/2026 tidak bisa dimulai September 2026 (itu jendela ganjil berikutnya)
        $this->actingAs($user)->post(route('academic.store'), $base + ['start_date' => '2026-09-07'])
            ->assertSessionHasErrors('start_date');

        $this->actingAs($user)->post(route('academic.store'), $base + ['start_date' => '2026-03-30'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('2026-03-30', $p->academicRecords()->where('semester_no', 4)->firstOrFail()->periodDate()->toDateString());

        $this->actingAs($user)->post(route('academic.store'), [
            'semester_term' => 'ganjil', 'academic_year_start' => 2026, 'semester_no' => 5, 'status' => 'aktif', 'start_date' => '2026-09-07',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('2026-09-07', $p->academicRecords()->where('semester_no', 5)->firstOrFail()->periodDate()->toDateString());
    }

    public function test_timeline_reports_upcoming_running_and_ended(): void
    {
        $r = new AcademicRecord(['semester_no' => 5, 'semester_term' => 'ganjil', 'academic_year' => '2026/2027']);
        $this->assertNull($r->timeline(\Illuminate\Support\Carbon::parse('2026-12-20')));

        $r->start_date = '2026-09-07';
        $r->end_date = '2027-01-31';
        $this->assertSame(147, $r->timeline(\Illuminate\Support\Carbon::parse('2026-09-07'))['total']);

        $this->assertSame('upcoming', $r->timeline(\Illuminate\Support\Carbon::parse('2026-09-01'))['state']);
        $this->assertSame(6, $r->timeline(\Illuminate\Support\Carbon::parse('2026-09-01'))['days_until']);

        $running = $r->timeline(\Illuminate\Support\Carbon::parse('2026-12-20'));
        $this->assertSame('running', $running['state']);
        $this->assertSame(105, $running['day']);
        $this->assertSame(42, $running['left']);

        $this->assertSame('ended', $r->timeline(\Illuminate\Support\Carbon::parse('2027-02-01'))['state']);
    }

    public function test_end_date_validation(): void
    {
        [$user, $p] = $this->awardee();
        $s4 = ['semester_term' => 'genap', 'academic_year_start' => 2025, 'semester_no' => 4, 'status' => 'aktif', 'start_date' => '2026-03-30'];

        // selesai sebelum/sama dengan mulai, terlalu jauh, atau tanpa tanggal mulai ditolak
        $this->actingAs($user)->post(route('academic.store'), $s4 + ['end_date' => '2026-03-30'])->assertSessionHasErrors('end_date');
        $this->actingAs($user)->post(route('academic.store'), $s4 + ['end_date' => '2027-03-30'])->assertSessionHasErrors('end_date');
        $this->actingAs($user)->post(route('academic.store'), ['start_date' => null] + $s4 + ['end_date' => '2026-07-31'])->assertSessionHasErrors('start_date');

        $this->actingAs($user)->post(route('academic.store'), $s4 + ['end_date' => '2026-08-14'])
            ->assertSessionHasNoErrors()->assertRedirect();

        // Semester 5 yang rentangnya menimpa Semester 4 ditolak; yang berurutan diterima
        $s5 = ['semester_term' => 'ganjil', 'academic_year_start' => 2026, 'semester_no' => 5, 'status' => 'aktif'];
        $this->actingAs($user)->post(route('academic.store'), $s5 + ['start_date' => '2026-08-01', 'end_date' => '2027-01-31'])
            ->assertSessionHasErrors('end_date');
        $this->actingAs($user)->post(route('academic.store'), $s5 + ['start_date' => '2026-09-07', 'end_date' => '2027-01-31'])
            ->assertSessionHasNoErrors()->assertRedirect();
    }
}
