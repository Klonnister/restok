<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'name'     => ['required', 'string', 'min:2', 'max:150'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'password' => $user
                ? ['nullable', 'string', 'min:8', 'max:255']
                : ['required', 'string', 'min:8', 'max:255'],
            'role'     => ['required', 'string', 'exists:roles,name'],
            'status'   => ['required', 'in:pending,active,blocked'],
            'notes'    => [Rule::requiredIf($this->status === 'blocked'), 'nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'     => 'nombre',
            'email'    => 'correo electrónico',
            'password' => 'contraseña',
            'role'     => 'rol',
            'status'   => 'estado',
            'notes'    => 'notas',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'      => 'Ya existe un usuario con ese correo electrónico.',
            'role.exists'       => 'El rol seleccionado no es válido.',
            'status.in'         => 'El estado debe ser pendiente, activo o bloqueado.',
            'notes.required_if' => 'Las notas son obligatorias al bloquear un usuario.',
        ];
    }
}
