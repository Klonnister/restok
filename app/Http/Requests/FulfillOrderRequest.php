<?php

namespace App\Http\Requests;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class FulfillOrderRequest extends FormRequest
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
            'status' => ['required', new Enum(OrderStatus::class)],
            'fulfillment_type' => ['required', new Enum(FulfillmentType::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_status' => ['nullable', 'string', 'in:pending,paid'],
            'payment_method' => ['nullable', 'string', 'in:cash,transfer,deposit,credit'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'El estado es obligatorio.',
            'fulfillment_type.required' => 'El tipo de entrega es obligatorio.',
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'estado',
            'fulfillment_type' => 'tipo de entrega',
            'notes' => 'notas',
            'payment_status' => 'estado de pago',
            'payment_method' => 'método de pago',
        ];
    }
}
