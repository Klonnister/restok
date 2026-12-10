<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'min:3', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'image' => $this->route('category')
                ? ['nullable', 'image', 'max:1536']
                : ['required', 'image', 'max:1536'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'is_active' => 'estado',
            'image' => 'imagen',
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'La imagen es obligatoria al crear una categoría.',
            'image.max' => 'La imagen no debe pesar más de 1.5 MB.',
        ];
    }
}
