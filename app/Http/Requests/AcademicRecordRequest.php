<?php

namespace App\Http\Requests;

use App\Enums\AcademicStatus;
use App\Enums\DocSlot;
use App\Models\Profile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AcademicRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $profileId = Profile::where('user_id', $this->user()->id)->value('id');

        $rules = [
            'semester_no' => [
                'required', 'integer', 'between:1,14',
                Rule::unique('academic_records', 'semester_no')->where('profile_id', $profileId)->ignore($this->route('record')?->id),
            ],
            'semester_term' => [
                'required', Rule::in(['ganjil', 'genap']),
                Rule::unique('academic_records', 'semester_term')->where('profile_id', $profileId)
                    ->where('academic_year', (string) $this->input('academic_year'))->ignore($this->route('record')?->id),
            ],
            'academic_year_start' => ['nullable', 'integer', 'between:2000,2100'],
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'start_date' => ['nullable', 'date_format:Y-m-d', 'required_with:end_date'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(AcademicStatus::class)],
            'sks' => ['nullable', 'integer', 'between:0,40'],
            'ips' => ['nullable', 'numeric', 'between:0,4'],
            'ipk' => ['nullable', 'numeric', 'between:0,4'],
            'is_transition_month' => ['nullable', 'boolean'],
            'docs' => ['nullable', 'array'],
        ];

        foreach (DocSlot::academicSlots() as $slot) {
            $rules["docs.{$slot->value}"] = ['nullable', 'array', 'max:5'];
            $rules["docs.{$slot->value}.*"] = ['file', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];
        }

        return $rules;
    }

    /**
     * Form baru mengirim semester_term + academic_year_start (+ semester_no opsional). Data lama
     * (semester_no + academic_year saja) tetap diterima: semester_term dibaca dari paritas semester_no.
     */
    protected function prepareForValidation(): void
    {
        $merge = [];
        $start = $this->input('academic_year_start');
        $term = $this->input('semester_term');

        if (is_numeric($start)) {
            $merge['academic_year'] = (int) $start.'/'.((int) $start + 1);
        } elseif (preg_match('/^(\d{4})\//', (string) $this->input('academic_year'), $m)) {
            $start = (int) $m[1];
        }

        $no = $this->input('semester_no');
        if (($no === null || $no === '') && is_numeric($start) && in_array($term, ['ganjil', 'genap'], true)) {
            $merge['semester_no'] = $this->guessSemesterNo((int) $start, $term);
        }

        if (! in_array($term, ['ganjil', 'genap'], true) && is_numeric($no)) {
            $merge['semester_term'] = ((int) $no % 2 === 1) ? 'ganjil' : 'genap';
        }

        $this->merge($merge);
    }

    /** Hitung semester ke-N dari semester tercatat terdekat; bila belum ada, dari tahun angkatan. */
    private function guessSemesterNo(int $start, string $term): int
    {
        $index = fn (int $year, string $t) => $year * 2 + ($t === 'genap' ? 1 : 0);
        $target = $index($start, $term);
        $profile = Profile::where('user_id', $this->user()->id)->first();

        $anchor = $profile?->academicRecords()
            ->where('id', '!=', $this->route('record')?->id ?? 0)->get()
            ->sortBy(fn ($r) => abs($index($r->startYear(), $r->term()) - $target))->first();

        if ($anchor) {
            return $anchor->semester_no + ($target - $index($anchor->startYear(), $anchor->term()));
        }

        $base = $profile?->cohort_year ?? $start;

        return max(1, ($start - $base) * 2 + ($term === 'genap' ? 2 : 1));
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('academic_year')) {
                    return;
                }
                [$a, $b] = array_map('intval', explode('/', (string) $this->input('academic_year')));
                if ($b !== $a + 1) {
                    $validator->errors()->add('academic_year', 'Tahun akademik harus berurutan, contoh 2025/2026.');
                }
            },
            function (Validator $validator) {
                $date = $this->input('start_date');
                if ($validator->errors()->hasAny(['academic_year', 'start_date']) || blank($date)) {
                    return;
                }
                $term = $this->input('semester_term');
                if (! in_array($term, ['ganjil', 'genap'], true)) {
                    return;
                }
                [$a, $b] = array_map('intval', explode('/', (string) $this->input('academic_year')));
                // Ganjil mulai Jun–Des tahun awal; genap mulai Des tahun awal – Agu tahun akhir.
                [$min, $max] = $term === 'ganjil' ? ["{$a}-06-01", "{$a}-12-31"] : ["{$a}-12-01", "{$b}-08-31"];
                if ($date < $min || $date > $max) {
                    $fmt = fn (string $d) => Carbon::parse($d)->locale('id')->translatedFormat('j F Y');
                    $validator->errors()->add('start_date', 'Tanggal mulai semester '.ucfirst($term)." {$a}/{$b} harus antara {$fmt($min)} dan {$fmt($max)}.");
                }
            },
            function (Validator $validator) {
                $start = $this->input('start_date');
                $end = $this->input('end_date');
                if ($validator->errors()->hasAny(['start_date', 'end_date']) || blank($start) || blank($end)) {
                    return;
                }
                if ($end <= $start || $end > Carbon::parse($start)->addDays(240)->toDateString()) {
                    $validator->errors()->add('end_date', 'Tanggal selesai harus setelah tanggal mulai dan paling lama sekitar 8 bulan sesudahnya.');

                    return;
                }
                $profileId = Profile::where('user_id', $this->user()->id)->value('id');
                $clash = \App\Models\AcademicRecord::where('profile_id', $profileId)
                    ->where('id', '!=', $this->route('record')?->id ?? 0)
                    ->whereNotNull('start_date')->whereNotNull('end_date')
                    ->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->first();
                if ($clash) {
                    $validator->errors()->add('end_date', 'Rentang tanggal tumpang tindih dengan Semester '.$clash->semester_no.' ('.$clash->periodLabel().').');
                }
            },
            function (Validator $validator) {
                $no = $this->input('semester_no');
                $term = $this->input('semester_term');
                if ($validator->errors()->has('semester_no') || ! is_numeric($no) || ! in_array($term, ['ganjil', 'genap'], true)) {
                    return;
                }
                $expected = ((int) $no % 2 === 1) ? 'ganjil' : 'genap';
                if ($expected !== $term) {
                    $validator->errors()->add('semester_no', "Semester ke-{$no} adalah semester ".ucfirst($expected).', tidak cocok dengan pilihan '.ucfirst($term).'.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'semester_no' => 'semester ke-', 'semester_term' => 'semester', 'academic_year' => 'tahun akademik', 'academic_year_start' => 'tahun akademik', 'start_date' => 'tanggal mulai semester', 'end_date' => 'tanggal selesai semester', 'sks' => 'SKS',
            'ips' => 'IPS', 'ipk' => 'IPK', 'docs.*.*' => 'dokumen',
        ];
    }

    public function messages(): array
    {
        return [
            'semester_no.unique' => 'Semester tersebut sudah tercatat.',
            'semester_no.between' => 'Semester ke- hasil hitung otomatis di luar 1–14. Isi kolom "Semester ke-" secara manual.',
            'start_date.required_with' => 'Isi tanggal mulai semester terlebih dahulu bila tanggal selesai diisi.',
            'semester_term.unique' => 'Semester '.ucfirst((string) $this->input('semester_term')).' '.$this->input('academic_year').' sudah tercatat.',
        ];
    }

    public function payload(): array
    {
        return $this->safe()->except(['docs', 'academic_year_start']);
    }
}
