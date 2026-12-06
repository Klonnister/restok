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
            'name' => [
                'required', 'string', 'min:3', 'max:120',
                Rule::unique('product_types', 'name')->ignore($productType),
            ],
        ];
    }
}
