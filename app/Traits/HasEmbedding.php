<?php

namespace App\Traits;

use App\Jobs\GenerateEmbeddingJob;

trait HasEmbedding
{
    public static function bootHasEmbedding(): void
    {
        static::created(function (self $model) {
            GenerateEmbeddingJob::dispatch($model);
        });

        static::updated(function (self $model) {
            if ($model->wasChanged($model->embeddableFields())) {
                GenerateEmbeddingJob::dispatch($model);
            }
        });
    }

    abstract public function embeddableText(): string;

    protected function embeddableFields(): array
    {
        return ['name', 'description'];
    }
}
