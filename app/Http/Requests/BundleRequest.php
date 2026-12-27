<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BundleRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:20000'],
            'image' => $this->route('bundle')
                ? ['nullable', 'image', 'max:1536']
                : ['required', 'image', 'max:1536'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'sale_price' => ['nullable', 'numeric', 'min:0.01', 'lt:price'],
            'sale_percentage' => ['nullable', 'integer', 'min:1', 'max:99'],
            'is_active' => ['required', 'boolean'],
            'disabled_at' => ['nullable', 'date'],
            'products' => ['required', 'array', 'min:1'],
            'products.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'products.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'image' => 'imagen',
            'price' => 'precio',
            'sale_price' => 'precio de oferta',
            'sale_percentage' => 'porcentaje de descuento',
            'is_active' => 'estado',
            'disabled_at' => 'fecha de desactivación',
            'products' => 'productos',
            'products.*.product_id' => 'producto',
            'products.*.quantity' => 'cantidad',
        ];
    }

    public function messages(): array
    {
        return [
            'price.min' => 'El precio debe ser mayor a Q0.00.',
            'image.required' => 'La imagen es obligatoria al crear un combo.',
            'products.min' => 'El combo debe tener al menos un producto.',
            'products.*.product_id.exists' => 'El producto seleccionado no existe.',
        ];
    }
}
