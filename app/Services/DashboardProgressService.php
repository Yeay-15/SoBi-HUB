<?php

namespace App\Services;

use App\Enums\GpaStatus;
use App\Models\AcademicRecord;
use App\Models\Activity;
use App\Models\Profile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Ringkasan akademik & kegiatan untuk dashboard (Fase 3b-8). Hanya membaca data milik profil.
 */
class DashboardProgressService
{
    public const RECENT_ACTIVITIES = 3;

    /** Bulan acuan bawaan semester (AcademicRecord::defaultPeriodDate): ganjil ⇒ September, genap ⇒ Februari. */
    public const SEMESTER_MONTHS = [2, 9];

    /**
     * @return array{academic: array<string, mixed>|null, activities: array<string, mixed>}
     */
    public function progress(Profile $profile, ?Carbon $now = null, ?Carbon $reportMonth = null): array
    {
        $now ??= now();

        return [
            'academic' => $this->academic($profile, $now),
            'activities' => $this->activities($profile, $now),
            'reminder' => $this->semesterReminder($profile, $reportMonth ?? $now->copy()->startOfMonth()->subMonth()),
        ];
    }

    /**
     * Pengingat pergantian semester untuk bulan laporan yang sedang disiapkan. Hanya berlaku di bulan acuan
     * semester; null bila datanya sudah lengkap (semester ada, ditandai pergantian, KRS & KHS terunggah).
     *
     * @return array{text: string, url: string, label: string}|null
     */
    public function semesterReminder(Profile $profile, Carbon $month): ?array
    {
        $period = $month->copy()->locale('id')->translatedFormat('F Y');
        $records = $profile->academicRecords()->with('attachments')->get();
        /** @var AcademicRecord|null $record */
        $record = $records->first(fn (AcademicRecord $r) => $r->periodDate()->isSameMonth($month));

        // Di luar bulan bawaan (Feb/Sep) pengingat hanya muncul bila ada semester yang tanggal mulainya diatur ke bulan ini.
        if ($record === null && ! in_array($month->month, self::SEMESTER_MONTHS, true)) {
            return null;
        }

        // Semester yang biasanya mulai bulan ini sudah dipindah ke bulan lain lewat tanggal mulai: jangan diingatkan.
        if ($record === null && $records->contains(fn (AcademicRecord $r) => $r->start_date && $r->defaultPeriodDate()->isSameMonth($month))) {
            return null;
        }

        if ($record === null) {
            return ['text' => "Laporan {$period} jatuh di awal semester. Tambahkan data semester baru beserta KRS/KHS.", 'url' => route('academic.create'), 'label' => 'Tambah semester'];
        }

        if (! $record->is_transition_month) {
            return ['text' => "Semester {$record->semester_no} belum ditandai \"Bulan pergantian semester\", sehingga laporan {$period} tidak menyertakan bagian akademik.", 'url' => route('academic.edit', $record), 'label' => 'Tandai sekarang'];
        }

        $have = $record->attachments->map(fn ($a) => $a->doc_slot->value)->all();
        $missing = collect(['krs' => 'KRS', 'khs' => 'KHS'])->reject(fn ($label, $slot) => in_array($slot, $have, true))->values();

        return $missing->isEmpty() ? null : ['text' => 'Belum diunggah: '.$missing->implode(' & ')." semester {$record->semester_no}.", 'url' => route('academic.edit', $record), 'label' => 'Unggah dokumen'];
    }

    /** Semester terbaru (nomor tertinggi) beserta status IPK terhadap ambang profil; null bila belum ada data. */
    private function academic(Profile $profile, Carbon $now): ?array
    {
        /** @var AcademicRecord|null $record */
        $record = $profile->academicRecords()->orderByDesc('semester_no')->first();
        if ($record === null) {
            return null;
        }

        $gpa = $record->gpaStatus($profile->gpa_threshold);
        $profileStatus = \App\Enums\AcademicStatus::tryFrom((string) $profile->academic_status);

        return [
            'record' => $record,
            'timeline' => $record->timeline($now),
            'label' => $record->auditLabel(),
            'status_label' => $record->status->label(),
            'ipk' => $record->ipk,
            'ips' => $record->ips,
            'sks' => $record->sks,
            'gpa' => $gpa,
            'below' => $gpa === GpaStatus::Below,
            // Status kuliah di Pengaturan tidak diubah otomatis; hanya diingatkan bila berbeda dari semester terbaru.
            'status_mismatch' => $profileStatus !== null && $profileStatus !== $record->status,
            'profile_status_label' => $profileStatus?->label(),
            'threshold' => number_format((float) $profile->gpa_threshold, 2, '.', ''),
        ];
    }

    /** Kegiatan yang dimulai bulan ini (dan yang bertema Green Initiative) serta beberapa yang terbaru. */
    private function activities(Profile $profile, Carbon $now): array
    {
        $month = $profile->activities()
            // whereDate: kolom bisa tersimpan sebagai 'Y-m-d 00:00:00', sehingga hari terakhir bulan tidak boleh lolos.
            ->whereDate('start_date', '>=', $now->copy()->startOfMonth()->toDateString())
            ->whereDate('start_date', '<=', $now->copy()->endOfMonth()->toDateString())
            ->get(['id', 'type']);

        /** @var Collection<int, Activity> $recent */
        $recent = $profile->activities()->orderByDesc('start_date')->orderByDesc('id')->limit(self::RECENT_ACTIVITIES)->get();

        return [
            'month_label' => $now->copy()->startOfMonth()->locale('id')->translatedFormat('F Y'),
            'month_count' => $month->count(),
            'month_green' => $month->filter(fn (Activity $a) => $a->type->isGreen())->count(),
            'recent' => $recent,
            'total' => $profile->activities()->count(),
        ];
    }
}
