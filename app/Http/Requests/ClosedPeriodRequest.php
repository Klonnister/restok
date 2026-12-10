<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClosedPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'all_day' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date_format:H:i', 'required_if:all_day,false'],
            'ends_at' => ['nullable', 'date_format:H:i', 'required_if:all_day,false', 'after:starts_at'],
            'reason' => ['nullable', 'string', 'max:255'],
            'repeats_yearly' => ['boolean'],
        ];
    }
}
