<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MonthlyAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'allocated_amount' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];
    }

    public function attributes(): array
    {
        return ['allocated_amount' => 'nominal alokasi'];
    }
}
