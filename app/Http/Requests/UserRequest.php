<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Propaganistas\LaravelPhone\Rules\Phone;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', (new Phone)->international()],
            'avatar' => ['nullable', 'image', 'max:1536'],
            'password' => $user
                ? ['nullable', 'string', 'min:8', 'max:255']
                : ['required', 'string', 'min:8', 'max:255'],
            'role' => [Rule::requiredIf(fn () => $this->status === 'active'), 'nullable', 'string', 'exists:roles,name'],
            'status' => ['required', 'in:pending,active,blocked'],
            'notes' => [Rule::requiredIf($this->status === 'blocked'), 'nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'password' => 'contraseña',
            'role' => 'rol',
            'status' => 'estado',
            'notes' => 'notas',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Ya existe un usuario con ese correo electrónico.',
            'phone.phone' => 'El número de teléfono no es válido. Incluye el código de país (ej: +502 1234 5678).',
            'role.exists' => 'El rol seleccionado no es válido.',
            'status.in' => 'El estado debe ser pendiente, activo o bloqueado.',
            'role.required_if' => 'El rol es obligatorio para activar un usuario.',
            'notes.required_if' => 'Las notas son obligatorias al bloquear un usuario.',
        ];
    }
}
