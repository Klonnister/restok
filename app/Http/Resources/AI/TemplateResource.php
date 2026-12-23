<?php

namespace App\Http\Resources\AI;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'ai_model_id' => $this->ai_model_id,
            'ai_model' => [
                'id' => $this->aiModel->id,
                'name' => $this->aiModel->name,
                'config' => $this->aiModel->config,
            ],
            'params' => $this->params,
            'prompt' => $this->prompt,
        ];
    }
}
