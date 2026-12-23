<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class TemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'ai_model_id' => ['required', 'integer', 'exists:ai_models,id'],
            'params' => ['nullable', 'array'],
            'prompt' => ['required', 'string', 'min:5', 'max:4000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'ai_model_id' => 'modelo',
            'params' => 'parámetros',
            'prompt' => 'instrucción',
        ];
    }

    public function messages(): array
    {
        return [
            'prompt.min' => 'La instrucción debe tener al menos 5 caracteres.',
            'prompt.max' => 'La instrucción no puede exceder 4,000 caracteres.',
        ];
    }
}
