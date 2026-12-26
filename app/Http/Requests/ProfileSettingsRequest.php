<?php

namespace App\Http\Requests;

use App\Enums\AcademicStatus;
use App\Models\Profile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $profileId = Profile::where('user_id', $this->user()->id)->value('id');

        return [
            'name' => ['required', 'string', 'max:150'],
            'nim' => ['nullable', 'string', 'max:32', Rule::unique('profiles', 'nim')->ignore($profileId)],
            'program_study' => ['required', 'string', 'max:150'],
            'faculty' => ['nullable', 'string', 'max:150'],
            'university' => ['required', 'string', 'max:150'],
            'cohort_year' => ['required', 'integer', 'between:2000,2100'],
            'batch_name' => ['nullable', 'string', 'max:50'],
            'academic_status' => ['required', Rule::enum(AcademicStatus::class)],
            'gpa_threshold' => ['required', 'numeric', 'between:0,4'],
            'report_due_day' => ['required', 'integer', 'between:1,28'],
            'carry_over_enabled' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'program_study' => 'program studi', 'university' => 'perguruan tinggi', 'cohort_year' => 'angkatan', 'batch_name' => 'nama angkatan',
            'academic_status' => 'status kuliah', 'gpa_threshold' => 'batas minimal IPK', 'report_due_day' => 'tanggal jatuh tempo',
        ];
    }
}
