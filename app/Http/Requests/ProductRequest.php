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
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'min:5', 'max:2500'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'product_type_id' => ['required', 'integer', 'exists:product_types,id'],
            'is_available' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'max:1536'],
        ];
    }
}
