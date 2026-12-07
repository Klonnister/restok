<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'customer_id'        => ['required', 'integer', 'exists:customers,id'],
            'fulfillment_type'   => ['required', 'string', 'in:dine_in,takeout'],
            'notes'              => ['nullable', 'string', 'max:500'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.type'       => ['required', 'string', 'in:product,bundle'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.bundle_id'  => ['nullable', 'integer', 'exists:bundles,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notes'      => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id'        => 'cliente',
            'fulfillment_type'   => 'tipo de pedido',
            'notes'              => 'notas',
            'items'              => 'productos',
            'items.*.type'       => 'tipo de item',
            'items.*.product_id' => 'producto',
            'items.*.bundle_id'  => 'combo',
            'items.*.quantity'   => 'cantidad',
            'items.*.notes'      => 'notas del item',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.exists'          => 'El cliente seleccionado no existe.',
            'fulfillment_type.in'         => 'El tipo de pedido debe ser "para comer aquí" o "para llevar".',
            'items.min'                   => 'El pedido debe tener al menos un producto.',
            'items.*.type.in'             => 'El tipo de item debe ser producto o combo.',
            'items.*.product_id.exists'   => 'El producto seleccionado no existe.',
            'items.*.bundle_id.exists'    => 'El combo seleccionado no existe.',
            'items.*.quantity.min'        => 'La cantidad debe ser al menos 1.',
            'items.*.quantity.max'        => 'La cantidad no puede exceder 99.',
        ];
    }
}
