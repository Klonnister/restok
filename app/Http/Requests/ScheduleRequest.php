<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedules'              => ['required', 'array', 'size:7'],
            'schedules.*.id'         => ['required', 'integer', 'exists:schedules,id'],
            'schedules.*.is_closed'  => ['required', 'boolean'],
            'schedules.*.opens_at'   => ['nullable', 'date_format:H:i'],
            'schedules.*.closes_at'  => ['nullable', 'date_format:H:i'],
        ];
    }
}
