<?php

namespace App\Http\Requests;

use App\Enums\FulfillmentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Propaganistas\LaravelPhone\Rules\Phone;

class OrderRequest extends FormRequest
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
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['nullable', (new Phone)->international()],
            'customer_email' => ['nullable', 'email', 'max:100'],
            'fulfillment_type' => ['required', new Enum(FulfillmentType::class)],
            'notes' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:10'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', 'string', 'in:product,bundle'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.bundle_id' => ['nullable', 'integer', 'exists:bundles,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notes' => ['nullable', 'string', 'max:200'],
            'payment_method' => ['nullable', 'string', 'in:cash,transfer,deposit,credit'],
            'payment_status' => ['nullable', 'string', 'in:pending,paid'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'cliente',
            'customer_name' => 'nombre del cliente',
            'customer_phone' => 'teléfono del cliente',
            'customer_email' => 'correo del cliente',
            'fulfillment_type' => 'tipo de pedido',
            'notes' => 'notas',
            'coupon_code' => 'código de cupón',
            'items' => 'productos',
            'items.*.type' => 'tipo de item',
            'items.*.product_id' => 'producto',
            'items.*.bundle_id' => 'combo',
            'items.*.quantity' => 'cantidad',
            'items.*.notes' => 'notas del item',
            'payment_method' => 'método de pago',
            'payment_status' => 'estado de pago',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.exists' => 'El cliente seleccionado no existe.',
            'customer_phone.phone' => 'El número de teléfono no es válido. Incluye el código de país (ej: +502 1234 5678).',
            'fulfillment_type.enum' => 'El tipo de entrega seleccionado no es válido.',
            'items.min' => 'El pedido debe tener al menos un producto.',
            'items.*.type.in' => 'El tipo de item debe ser producto o combo.',
            'items.*.product_id.exists' => 'El producto seleccionado no existe.',
            'items.*.bundle_id.exists' => 'El combo seleccionado no existe.',
            'items.*.quantity.min' => 'La cantidad debe ser al menos 1.',
            'items.*.quantity.max' => 'La cantidad no puede exceder 99.',
            'payment_method.in' => 'El método de pago seleccionado no es válido.',
        ];
    }
}
