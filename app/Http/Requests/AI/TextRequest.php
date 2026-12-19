<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class TextRequest extends FormRequest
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
        ];
    }

    public function attributes(): array
    {
        return [
            'model_id' => 'modelo',
            'prompt' => 'instrucción',
            'params' => 'parámetros',
        ];
    }

    public function messages(): array
    {
        return [
            'prompt.min' => 'La instrucción debe tener al menos 5 caracteres.',
            'prompt.max' => 'La instrucción no puede exceder 4000 caracteres.',
        ];
    }
}
