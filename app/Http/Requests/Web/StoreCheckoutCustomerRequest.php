<?php

namespace App\Http\Requests\Web;

use App\Rules\TurnstileRule;
use Illuminate\Foundation\Http\FormRequest;
use Propaganistas\LaravelPhone\Rules\Phone;

class StoreCheckoutCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cf_turnstile_response' => ['required', new TurnstileRule],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', (new Phone)->international(), 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'pin' => ['required', 'digits:4'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'phone' => 'teléfono',
            'email' => 'correo electrónico',
            'pin' => 'PIN',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.phone' => 'El número de teléfono no es válido.',
            'phone.unique' => 'Ya existe una cuenta con ese número de teléfono.',
            'email.unique' => 'Ya existe una cuenta con ese correo electrónico. Intenta con otro o déjalo en blanco.',
            'pin.required' => 'El PIN es obligatorio.',
            'pin.digits' => 'El PIN debe ser exactamente 4 dígitos numéricos.',
        ];
    }
}
