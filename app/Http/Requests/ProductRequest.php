<?php

namespace App\Http\Requests;

use App\Enums\OrderType;
use App\Enums\ProductType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'type' => ['required', Rule::enum(ProductType::class)],
            'order_type' => ['required', Rule::enum(OrderType::class)],
            'is_available' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ];
    }
}
