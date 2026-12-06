<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BrandRequest extends FormRequest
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
            'name'      => ['required', 'string', 'min:3', 'max:120'],
            'is_active' => ['boolean'],
            'image'     => $this->route('brand')
                ? ['nullable', 'image', 'max:1536']
                : ['required', 'image', 'max:1536'],
        ];
    }
}
