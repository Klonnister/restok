<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_status' => ['required', 'string', 'in:pending,paid'],
            'payment_method' => ['nullable', 'string', 'in:cash,transfer,deposit,credit'],
        ];
    }

    public function attributes(): array
    {
        return [
            'payment_status' => 'estado de pago',
            'payment_method' => 'método de pago',
        ];
    }

    public function messages(): array
    {
        return [
            'payment_status.in' => 'El estado de pago seleccionado no es válido.',
            'payment_method.in' => 'El método de pago seleccionado no es válido.',
        ];
    }
}
