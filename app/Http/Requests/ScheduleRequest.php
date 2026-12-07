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

    public function attributes(): array
    {
        return [
            'schedules'             => 'horarios',
            'schedules.*.id'        => 'ID de horario',
            'schedules.*.is_closed' => 'cerrado',
            'schedules.*.opens_at'  => 'hora de apertura',
            'schedules.*.closes_at' => 'hora de cierre',
        ];
    }

    public function messages(): array
    {
        return [
            'schedules.*.id.exists'              => 'El horario seleccionado no existe.',
            'schedules.*.opens_at.date_format'   => 'La hora de apertura debe tener el formato HH:MM.',
            'schedules.*.closes_at.date_format'  => 'La hora de cierre debe tener el formato HH:MM.',
        ];
    }
}
