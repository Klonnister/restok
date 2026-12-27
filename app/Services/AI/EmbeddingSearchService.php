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
     * @param  float|null  $threshold  Max cosine distance (0–2). Lower = stricter. Null = no filter.
     * @return int[]
     */
    public function search(string $modelClass, string $text, int $limit = 15, ?float $threshold = null): array
    {
        $aiModel = AiModel::active()->ofType('embedding')->where('is_default', true)->firstOrFail();
        $vector = '['.implode(',', $this->openAI->embed($text, $aiModel, Auth::id())).']';

        $query = $modelClass::query()
            ->whereNotNull('embedding')
            ->orderByRaw('embedding <=> ?::vector', [$vector])
            ->limit($limit);

        if ($threshold !== null) {
            $query->whereRaw('(embedding <=> ?::vector) < ?', [$vector, $threshold]);
        }

        return $query->pluck('id')->all();
    }
}
