<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class ImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'model_id' => ['required', 'integer', 'exists:ai_models,id'],
            'prompt' => ['required', 'string', 'min:5', 'max:4000'],
            'params' => ['nullable', 'array'],
            'reference_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'model_id' => 'modelo',
            'prompt' => 'instrucción',
            'params' => 'parámetros',
            'reference_image' => 'imagen de referencia',
        ];
    }

    public function messages(): array
    {
        return [
            'prompt.min' => 'La instrucción debe tener al menos 5 caracteres.',
            'prompt.max' => 'La instrucción no puede exceder 4000 caracteres.',
            'reference_image.mimes' => 'La imagen de referencia debe ser JPG, JPEG, PNG o WebP.',
            'reference_image.max' => 'La imagen de referencia no puede exceder 2 MB.',
        ];
    }
}
