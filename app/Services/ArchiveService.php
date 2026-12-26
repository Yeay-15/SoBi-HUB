<?php

namespace App\Services;

use App\Models\AcademicRecord;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\FundingDisbursement;
use App\Models\Profile;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Explorer Arsip (Modul 6): tampilan virtual di atas tabel `attachments` - tidak menyalin file (D-05).
 * Hierarki: Tahun → Bulan → Folder (Keuangan | Akademik | Kegiatan | SK & Resmi).
 */
class ArchiveService
{
    /**
     * @return Collection<int, array{attachment: Attachment, date: Carbon, year: int, month: int, folder: \App\Enums\ArchiveFolder, source: string, url: ?string}>
     */
    public function items(Profile $profile): Collection
    {
        return $profile->attachments()->with('attachable')->get()
            ->map(function (Attachment $a) {
                $owner = $a->attachable;

                [$date, $source, $url] = match (true) {
                    $owner instanceof Transaction => [
                        Carbon::create($owner->report_year, $owner->report_month, 1),
                        $owner->description, route('transactions.edit', $owner),
                    ],
                    $owner instanceof FundingDisbursement => [
                        Carbon::parse($owner->received_at),
                        'Dana masuk '.$owner->pocket->label(), route('funding.show', $owner),
                    ],
                    $owner instanceof AcademicRecord => [
                        $owner->periodDate(), 'Semester '.$owner->semester_no.' ('.$owner->academic_year.')',
                        route('academic.edit', $owner),
                    ],
                    $owner instanceof Activity => [
                        Carbon::parse($owner->start_date), $owner->title, route('activities.edit', $owner),
                    ],
                    default => [null, null, null],
                };

                if ($date === null) {
                    return null; // lampiran yatim (induk sudah hilang) tidak ditampilkan
                }

                return [
                    'attachment' => $a, 'date' => $date, 'year' => $date->year, 'month' => $date->month,
                    'folder' => $a->doc_slot->folder(), 'source' => $source, 'url' => $url,
                ];
            })
            ->filter()
            ->values();
    }
}
