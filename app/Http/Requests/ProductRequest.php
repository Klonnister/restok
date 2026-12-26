<?php

namespace App\Http\Requests;

use App\Models\ProductType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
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
        $typeId = (int) ($this->query('tipo') ?? 1);
        $type = ProductType::find($typeId);

        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'min:5', 'max:2500'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'sale_price' => ['nullable', 'numeric', 'min:0.01', 'lt:price'],
            'sale_percentage' => ['nullable', 'integer', 'min:1', 'max:99'],
            'category_id' => ($type?->accepts_category ?? true)
                ? ['required', 'integer', 'exists:categories,id']
                : ['nullable', 'integer', 'exists:categories,id'],
            'brand_id' => ($type?->accepts_brand ?? true)
                ? ['required', 'integer', 'exists:brands,id']
                : ['nullable', 'integer', 'exists:brands,id'],
            'is_available' => ['required', 'boolean'],
            'image' => $this->route('product')
                ? ['nullable', 'image', 'max:1536']
                : ['required', 'image', 'max:1536'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'price' => 'precio',
            'sale_price' => 'precio oferta',
            'sale_percentage' => 'porcentaje de descuento',
            'category_id' => 'categoría',
            'brand_id' => 'marca',
            'is_available' => 'disponibilidad',
            'image' => 'imagen',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'La categoría seleccionada no existe.',
            'price.min' => 'El precio debe ser mayor a Q0.00.',
            'image.required' => 'La imagen es obligatoria al crear un producto.',
            'image.max' => 'La imagen no debe pesar más de 1.5 MB.',
        ];
    }
}
