<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductTypeRequest extends FormRequest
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
        $productType = $this->route('productType');

        return [
            'code' => [
                'required', 'string', 'min:3', 'max:60',
                Rule::unique('product_types', 'code')->ignore($productType),
            ],
            'icon' => ['nullable', 'string', 'max:80'],
            'accepts_orders' => ['required', 'boolean'],
            'accepts_brand' => ['required', 'boolean'],
            'accepts_category' => ['required', 'boolean'],
            'accepts_dine_in' => ['required', 'boolean'],
            'name' => [
                'required', 'string', 'min:3', 'max:120',
                Rule::unique('product_types', 'name')->ignore($productType),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'código',
            'icon' => 'ícono',
            'accepts_orders' => 'acepta pedidos',
            'accepts_brand' => 'acepta marcas',
            'accepts_category' => 'acepta categorías',
            'accepts_dine_in' => 'acepta consumo en el lugar',
            'name' => 'nombre',
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'Ya existe un tipo de producto con ese código.',
            'name.unique' => 'Ya existe un tipo de producto con ese nombre.',
        ];
    }
}
