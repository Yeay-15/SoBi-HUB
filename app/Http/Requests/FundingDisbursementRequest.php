<?php

namespace App\Http\Requests;

use App\Enums\Pocket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FundingDisbursementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_year' => ['required', 'integer', 'between:2020,2100'],
            'pocket' => ['required', Rule::enum(Pocket::class)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'received_at' => ['required', 'date'],
            'coverage_months' => ['required_if:pocket,living', 'nullable', 'integer', 'between:1,24'],
            'coverage_start_month' => ['nullable', 'integer', 'between:1,12'],
            'semester_term' => ['required_if:pocket,ukt', 'nullable', Rule::in(['ganjil', 'genap'])],
            'destination_account' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proofs' => ['nullable', 'array', 'max:10'],
            'proofs.*' => ['file', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'period_year' => 'tahun periode', 'amount' => 'nominal', 'received_at' => 'tanggal terima',
            'coverage_months' => 'cakupan bulan', 'coverage_start_month' => 'bulan mulai cakupan', 'semester_term' => 'semester', 'destination_account' => 'rekening tujuan',
            'proofs.*' => 'bukti',
        ];
    }

    /** Data untuk model (tanpa file). */
    public function payload(): array
    {
        $data = $this->safe()->except('proofs');

        // Semester hanya untuk UKT/SPP; cakupan bulan hanya untuk Biaya Hidup.
        if (($data['pocket'] ?? null) !== Pocket::Ukt->value) {
            $data['semester_term'] = null;
        }
        if (($data['pocket'] ?? null) !== Pocket::Living->value) {
            unset($data['coverage_months']);
            $data['coverage_start_month'] = null;
        }

        return $data;
    }
}
