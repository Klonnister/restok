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
            'name'                  => ['required', 'string', 'min:3', 'max:120'],
            'price'                 => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'is_active'             => ['required', 'boolean'],
            'disabled_at'           => ['nullable', 'date'],
            'products'              => ['required', 'array', 'min:1'],
            'products.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'products.*.quantity'   => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
