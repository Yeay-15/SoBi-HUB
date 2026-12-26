<?php

namespace App\Http\Requests;

use App\Enums\ActivityRole;
use App\Enums\ActivityType;
use App\Enums\ProgressStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ActivityType::class)],
            'title' => ['required', 'string', 'max:200'],
            'organizer' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::enum(ActivityRole::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'location' => ['nullable', 'string', 'max:150'],
            'progress_status' => ['required', Rule::enum(ProgressStatus::class)],
            'summary' => ['nullable', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => ['file', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'slots.*' => ['nullable', Rule::in(['photo', 'certificate'])],
            'captions.*' => ['nullable', 'string', 'max:255'],
            'sobi.*' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul', 'organizer' => 'penyelenggara', 'role' => 'peran', 'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal selesai', 'location' => 'lokasi', 'progress_status' => 'status progres',
            'summary' => 'ringkasan', 'files.*' => 'file dokumentasi',
        ];
    }

    public function payload(): array
    {
        return $this->safe()->except(['files', 'slots', 'captions', 'sobi']);
    }
}
