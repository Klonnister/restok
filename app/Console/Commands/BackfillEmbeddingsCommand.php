<?php

namespace App\Console\Commands;

use App\Jobs\GenerateEmbeddingJob;
use App\Models\Brand;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class BackfillEmbeddingsCommand extends Command
{
    protected $signature = 'embeddings:backfill {model? : product|bundle|brand|category}';

    protected $description = 'Dispatch embedding jobs for records that have no embedding yet';

    /** @var array<string, class-string<Model>> */
    private array $models = [
        'product' => Product::class,
        'bundle' => Bundle::class,
        'brand' => Brand::class,
        'category' => Category::class,
    ];

    public function handle(): int
    {
        $targets = $this->argument('model')
            ? [$this->argument('model') => $this->models[$this->argument('model')] ?? null]
            : $this->models;

        foreach ($targets as $name => $class) {
            if ($class === null) {
                $this->error("Unknown model: {$name}. Use product, bundle, brand or category.");

                return self::FAILURE;
            }

            $count = $class::query()->whereNull('embedding')->count();
            $this->info("Dispatching {$count} jobs for {$name}...");

            $class::query()->whereNull('embedding')->chunkById(100, function ($records) {
                foreach ($records as $record) {
                    GenerateEmbeddingJob::dispatch($record)->delay(now()->addMilliseconds(100));
                }
            });
        }

        $this->info('Done. Run `php artisan queue:work` to process the jobs.');

        return self::SUCCESS;
    }
}
