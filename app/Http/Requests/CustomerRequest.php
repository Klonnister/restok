<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Propaganistas\LaravelPhone\Rules\Phone;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', (new Phone)->international(), Rule::unique('users', 'phone')->ignore($customer)],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', 'in:active,blocked'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'bg_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:4', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'phone' => 'teléfono',
            'email' => 'correo electrónico',
            'status' => 'estado',
            'notes' => 'notas',
            'password' => 'contraseña',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.phone' => 'El número de teléfono no es válido. Incluye el código de país (ej: +502 1234 5678).',
            'phone.unique' => 'Ya existe un cliente con ese número de teléfono.',
            'status.in' => 'El estado debe ser activo o bloqueado.',
        ];
    }
}
