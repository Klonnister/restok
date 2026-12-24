<?php

namespace App\Services\AI;

use App\Models\AiModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EmbeddingSearchService
{
    public function __construct(private readonly OpenAIService $openAI) {}

    /**
     * Returns IDs of the closest records by cosine distance.
     *
     * @param  class-string<Model>  $modelClass
     * @return int[]
     */
    public function search(string $modelClass, string $text, int $limit = 15): array
    {
        $aiModel = AiModel::active()->ofType('embedding')->where('is_default', true)->firstOrFail();
        $vector = '['.implode(',', $this->openAI->embed($text, $aiModel, Auth::id())).']';

        return $modelClass::query()
            ->whereNotNull('embedding')
            ->orderByRaw('embedding <=> ?::vector', [$vector])
            ->limit($limit)
            ->pluck('id')
            ->all();
    }
}
