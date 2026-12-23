<?php

namespace App\Jobs;

use App\Models\AiErrorLog;
use App\Models\AiModel;
use App\Services\AI\OpenAIService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class GenerateEmbeddingJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Model $model) {}

    public function handle(OpenAIService $openAI): void
    {
        $text = $this->model->embeddableText();

        $aiModel = AiModel::active()->ofType('embedding')->where('is_default', true)->firstOrFail();

        try {
            $vector = $openAI->embed($text, $aiModel);
        } catch (Throwable $e) {
            AiErrorLog::create([
                'ai_model_id' => $aiModel->id,
                'provider' => $aiModel->provider,
                'model_identifier' => $aiModel->model_id,
                'type' => 'embedding',
                'request_payload' => ['text' => $text, 'model_class' => $this->model::class, 'model_id' => $this->model->id],
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode() ?: null,
            ]);

            throw $e;
        }

        // PDO does not implicitly cast text to pgvector — use raw SQL with ::vector
        DB::statement(
            'UPDATE '.$this->model->getTable().' SET embedding = ?::vector WHERE id = ?',
            ['['.implode(',', $vector).']', $this->model->id]
        );
    }
}
