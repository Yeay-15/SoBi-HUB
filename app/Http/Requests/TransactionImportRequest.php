<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransactionImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:'.(int) config('sobihub.import.max_kb', 1024)],
        ];
    }

    public function messages(): array
    {
        return [
            'csv.required' => 'Pilih file CSV terlebih dahulu.',
            'csv.file' => 'Unggahan harus berupa file.',
            'csv.mimes' => 'File harus berformat .csv (atau .txt berisi CSV).',
            'csv.max' => 'Ukuran file CSV maksimal '.(int) config('sobihub.import.max_kb', 1024).' KB.',
            'csv.uploaded' => 'File gagal diunggah. Coba lagi.',
        ];
    }
}
