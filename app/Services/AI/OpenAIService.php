<?php

namespace App\Services\AI;

use App\Models\AiModel;
use Illuminate\Http\UploadedFile;
use OpenAI\Client;
use RuntimeException;

class OpenAIService
{
    public function __construct(
        private readonly Client $client,
        private readonly AiRequestLogger $logger,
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
     */
    public function generateText(AiModel $model, string $prompt, array $overrides = [], ?int $userId = null): string
    {
        $params = $this->resolveParams($model, $overrides);
        $start = hrtime(true);

        $response = $this->client->chat()->create([
            'model' => $model->model_id,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            ...$params,
        ]);

        $durationMs = (int) round((hrtime(true) - $start) / 1_000_000);
        $text = $response->choices[0]->message->content ?? '';

        $this->logger->logText($model, $prompt, $text, $response->usage ?? null, $durationMs, $userId, $overrides);

        return $text;
    }

    /**
     * Generate an image using the given AiModel.
     * Returns a URL or data URI (base64) depending on the API response.
     */
    public function generateImage(AiModel $model, string $prompt, array $overrides = [], ?int $userId = null): string
    {
        $params = $this->resolveParams($model, $overrides);
        $start = hrtime(true);

        $response = $this->client->images()->create([
            'model' => $model->model_id,
            'prompt' => $prompt,
            'n' => 1,
            ...$params,
        ]);

        $durationMs = (int) round((hrtime(true) - $start) / 1_000_000);
        $url = $this->extractImageUrl($response->data[0]);

        $this->logger->logImage($model, $prompt, $url, $response->usage ?? null, $durationMs, $userId, $overrides, false);

        return $url;
    }

    /**
     * Edit an existing image using the given AiModel.
     * Returns a URL or data URI (base64) depending on the API response.
     */
    public function editImage(AiModel $model, string $prompt, UploadedFile $image, array $overrides = [], ?int $userId = null): string
    {
        $params = $this->resolveParams($model, $overrides);

        // PHP temp files have no extension, so Guzzle cannot detect the MIME type for the
        // multipart part. Copy to a temp path that includes the original extension first.
        $ext = $image->clientExtension() ?: 'png';
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ai_edit_'.uniqid().'.'.$ext;
        copy($image->getRealPath(), $tmpPath);

        $start = hrtime(true);

        try {
            $response = $this->client->images()->edit([
                'model' => $model->model_id,
                'image' => fopen($tmpPath, 'r'),
                'prompt' => $prompt,
                'n' => 1,
                ...$params,
            ]);
        } finally {
            @unlink($tmpPath);
        }

        $durationMs = (int) round((hrtime(true) - $start) / 1_000_000);
        $url = $this->extractImageUrl($response->data[0]);

        $this->logger->logImage($model, $prompt, $url, $response->usage ?? null, $durationMs, $userId, $overrides, true);

        return $url;
    }

    /**
     * Generate an embedding vector for the given text using the given AiModel.
     *
     * @return float[]
     */
    public function embed(string $text, AiModel $model, ?int $userId = null): array
    {
        $start = hrtime(true);

        $response = $this->client->embeddings()->create([
            'model' => $model->model_id,
            'input' => $text,
        ]);

        $durationMs = (int) round((hrtime(true) - $start) / 1_000_000);

        $this->logger->logEmbed($model, $text, $response->usage ?? null, $durationMs, $userId);

        return $response->embeddings[0]->embedding;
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

    private function extractImageUrl(object $item): string
    {
        if (! empty($item->url)) {
            return $item->url;
        }

        $b64 = $item->b64_json ?? null;
        if (! empty($b64)) {
            return 'data:image/png;base64,'.$b64;
        }

        throw new RuntimeException('La IA no devolvió una imagen. Intenta de nuevo.');
    }
}
