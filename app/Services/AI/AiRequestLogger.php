<?php

namespace App\Services\AI;

use App\Models\AiModel;
use App\Models\AiRequest;

class AiRequestLogger
{
    public function logText(
        AiModel $model,
        string $prompt,
        string $response,
        ?object $usage,
        int $durationMs,
        ?int $userId,
        array $params = [],
    ): void {
        $promptTokens = $usage?->promptTokens;
        $completionTokens = $usage?->completionTokens;

        AiRequest::create([
            'ai_model_id' => $model->id,
            'user_id' => $userId,
            'type' => 'text',
            'prompt' => $prompt,
            'response' => $response,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'total_tokens' => $usage?->totalTokens,
            'cost_usd' => $this->tokenCost($model, $promptTokens, $completionTokens),
            'duration_ms' => $durationMs,
            'status' => 'success',
            'meta' => $params ? ['params' => $params] : null,
        ]);
    }

    public function logImage(
        AiModel $model,
        string $prompt,
        string $url,
        ?object $usage,
        int $durationMs,
        ?int $userId,
        array $params = [],
        bool $hadReferenceImage = false,
    ): void {
        $meta = array_filter([
            'params' => $params ?: null,
            'had_reference_image' => $hadReferenceImage ?: null,
            'input_tokens_details' => $usage?->inputTokensDetails?->toArray(),
        ]);

        AiRequest::create([
            'ai_model_id' => $model->id,
            'user_id' => $userId,
            'type' => 'image',
            'prompt' => $prompt,
            'response' => $url,
            'prompt_tokens' => $usage?->inputTokens,
            'completion_tokens' => $usage?->outputTokens,
            'total_tokens' => $usage?->totalTokens,
            'cost_usd' => $this->imageCost($model, $usage),
            'duration_ms' => $durationMs,
            'status' => 'success',
            'meta' => $meta ?: null,
        ]);
    }

    public function logEmbed(
        AiModel $model,
        string $text,
        ?object $usage,
        int $durationMs,
        ?int $userId,
    ): void {
        AiRequest::create([
            'ai_model_id' => $model->id,
            'user_id' => $userId,
            'type' => 'embedding',
            'prompt' => $text,
            'prompt_tokens' => $usage?->promptTokens,
            'total_tokens' => $usage?->totalTokens,
            'cost_usd' => $this->tokenCost($model, $usage?->promptTokens, 0),
            'duration_ms' => $durationMs,
            'status' => 'success',
        ]);
    }

    private function markup(): float
    {
        return (float) config('services.openai.cost_markup', 1.15);
    }

    private function tokenCost(AiModel $model, ?int $promptTokens, ?int $completionTokens): float
    {
        $input = (($promptTokens ?? 0) / 1_000_000) * (float) ($model->input_token_price ?? 0);
        $output = (($completionTokens ?? 0) / 1_000_000) * (float) ($model->output_token_price ?? 0);

        return round(($input + $output) * $this->markup(), 8);
    }

    private function imageCost(AiModel $model, ?object $usage): float
    {
        if (! $usage) {
            return 0;
        }

        $pricing = $model->config['pricing'] ?? [];

        $textTokens = $usage->inputTokensDetails?->textTokens ?? 0;
        $imageTokens = $usage->inputTokensDetails?->imageTokens ?? 0;
        $outTokens = $usage->outputTokens ?? 0;

        $textCost = ($textTokens / 1_000_000) * (float) ($pricing['text_input'] ?? 0);
        $imageCost = ($imageTokens / 1_000_000) * (float) ($pricing['image_input'] ?? 0);
        $outputCost = ($outTokens / 1_000_000) * (float) ($pricing['output'] ?? 0);

        return round(($textCost + $imageCost + $outputCost) * $this->markup(), 8);
    }
}
