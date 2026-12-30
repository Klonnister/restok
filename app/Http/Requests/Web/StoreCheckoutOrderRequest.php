<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class StoreCheckoutOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:users,id'],
            'pin' => ['required', 'digits:4'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'coupon_code' => ['nullable', 'string', 'max:20'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', 'string', 'in:product,bundle'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.bundle_id' => ['nullable', 'integer', 'exists:bundles,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'cliente',
            'pin' => 'PIN',
            'customer_name' => 'nombre',
            'customer_email' => 'correo electrónico',
            'coupon_code' => 'código de cupón',
            'items' => 'productos',
            'items.*.type' => 'tipo de item',
            'items.*.product_id' => 'producto',
            'items.*.bundle_id' => 'combo',
            'items.*.quantity' => 'cantidad',
        ];
    }

    public function messages(): array
    {
        return [
            'items.min' => 'El pedido debe tener al menos un producto.',
            'items.*.type.in' => 'Tipo de item inválido.',
            'items.*.product_id.exists' => 'El producto seleccionado no existe.',
            'items.*.bundle_id.exists' => 'El combo seleccionado no existe.',
            'items.*.quantity.min' => 'La cantidad mínima es 1.',
            'items.*.quantity.max' => 'La cantidad máxima es 99.',
            'pin.digits' => 'El PIN debe ser exactamente 4 dígitos numéricos.',
        ];
    }
}
