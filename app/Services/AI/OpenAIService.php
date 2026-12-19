<?php

namespace App\Services\AI;

use App\Models\AiModel;
use OpenAI\Client;
use RuntimeException;

class OpenAIService
{
    public function __construct(
        private readonly Client $client,
    ) {}

    /**
     * Run input through omni-moderation-latest.
     * Returns null when safe, or an array of flagged category names with their scores when blocked.
     *
     * @return array<string, float>|null
     */
    public function moderate(string $input): ?array
    {
        $response = $this->client->moderations()->create([
            'model' => 'omni-moderation-latest',
            'input' => $input,
        ]);

        $result = $response->results[0];

        if (! $result->flagged) {
            return null;
        }

        $flagged = [];
        foreach ($result->categories as $name => $category) {
            if ($category->violated) {
                $flagged[$name] = round($category->score, 4);
            }
        }

        return $flagged;
    }

    /**
     * Generate a text completion using the given AiModel.
     * $overrides allows the user to customise param values (temperature, max_tokens, etc.)
     * but only with values that are listed in the model's config options.
     */
    public function generateText(AiModel $model, string $prompt, array $overrides = []): string
    {
        $params = $this->resolveParams($model, $overrides);

        $response = $this->client->chat()->create([
            'model' => $model->model_id,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            ...$params,
        ]);

        return $response->choices[0]->message->content ?? '';
    }

    /**
     * Build the final param array for the API call, merging user overrides with model defaults.
     * Only overrides whose key and value exist in the model config are accepted.
     */
    private function resolveParams(AiModel $model, array $overrides): array
    {
        $definitions = $model->config['params'] ?? [];
        $result = [];

        foreach ($definitions as $key => $definition) {
            $value = array_key_exists($key, $overrides)
                ? $overrides[$key]
                : $definition['default'];

            if (isset($definition['options'])) {
                $allowedValues = array_column($definition['options'], 'value');
                if (! in_array($value, $allowedValues, strict: true)) {
                    throw new RuntimeException("Valor inválido '{$value}' para el parámetro '{$key}'.");
                }
            }

            $result[$key] = $value;
        }

        return $result;
    }
}
