<?php

namespace App\Http\Requests;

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
        return [
            'name'         => ['required', 'string', 'min:3', 'max:120'],
            'description'  => ['nullable', 'string', 'min:5', 'max:2500'],
            'price'        => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'category_id'  => ['required', 'integer', 'exists:categories,id'],
            'brand_id'     => ['nullable', 'integer', 'exists:brands,id'],
            'is_available' => ['required', 'boolean'],
            'image'        => ['nullable', 'image', 'max:1536'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'         => 'nombre',
            'description'  => 'descripción',
            'price'        => 'precio',
            'category_id'  => 'categoría',
            'is_available' => 'disponibilidad',
            'image'        => 'imagen',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'La categoría seleccionada no existe.',
            'price.min'          => 'El precio debe ser mayor a Q0.00.',
            'image.max'          => 'La imagen no debe pesar más de 1.5 MB.',
        ];
    }
}
