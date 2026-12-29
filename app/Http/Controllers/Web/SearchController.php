<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\Brand;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Product;
use App\Services\AI\OpenAIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Throwable;

class SearchController extends Controller
{
    public function __invoke(Request $request, OpenAIService $openAI): JsonResponse
    {
        $query = trim($request->input('q', ''));
        $mode = $request->input('mode', 'text');

        if ($query === '') {
            return response()->json($this->emptyResults());
        }

        return $mode === 'vector'
            ? $this->vectorSearch($query, $openAI)
            : $this->textSearch($query);
    }

    private function textSearch(string $query): JsonResponse
    {
        $products = Product::query()
            ->with(['media', 'category'])
            ->where('is_available', true)
            ->where('name', 'ilike', "%{$query}%")
            ->orderBy('name')
            ->limit(12)
            ->get();

        $bundles = Bundle::query()
            ->with('media')
            ->where('is_active', true)
            ->where('name', 'ilike', "%{$query}%")
            ->orderBy('name')
            ->limit(12)
            ->get();

        $brands = Brand::query()
            ->with('media')
            ->where('is_active', true)
            ->where('name', 'ilike', "%{$query}%")
            ->orderBy('name')
            ->limit(12)
            ->get();

        $categories = Category::query()
            ->with('media')
            ->where('is_active', true)
            ->where('name', 'ilike', "%{$query}%")
            ->orderBy('name')
            ->limit(12)
            ->get();

        return response()->json([
            'products' => $this->formatProducts($products),
            'bundles' => $this->formatBundles($bundles),
            'brands' => $this->formatBrands($brands),
            'categories' => $this->formatCategories($categories),
        ]);
    }

    private function vectorSearch(string $query, OpenAIService $openAI): JsonResponse
    {
        try {
            $aiModel = AiModel::active()->ofType('embedding')->where('is_default', true)->firstOrFail();
            $embedding = $openAI->embed($query, $aiModel);
        } catch (Throwable) {
            return $this->textSearch($query);
        }

        $vector = '['.implode(',', $embedding).']';

        $threshold = 0.5;

        $products = Product::query()
            ->with(['media', 'category'])
            ->where('is_available', true)
            ->whereNotNull('embedding')
            ->whereRaw('(embedding <=> ?::vector) < ?', [$vector, $threshold])
            ->orderByRaw('embedding <=> ?::vector', [$vector])
            ->limit(12)
            ->get();

        $bundles = Bundle::query()
            ->with('media')
            ->where('is_active', true)
            ->whereNotNull('embedding')
            ->whereRaw('(embedding <=> ?::vector) < ?', [$vector, $threshold])
            ->orderByRaw('embedding <=> ?::vector', [$vector])
            ->limit(12)
            ->get();

        $brands = Brand::query()
            ->with('media')
            ->where('is_active', true)
            ->whereNotNull('embedding')
            ->whereRaw('(embedding <=> ?::vector) < ?', [$vector, $threshold])
            ->orderByRaw('embedding <=> ?::vector', [$vector])
            ->limit(12)
            ->get();

        $categories = Category::query()
            ->with('media')
            ->where('is_active', true)
            ->whereNotNull('embedding')
            ->whereRaw('(embedding <=> ?::vector) < ?', [$vector, $threshold])
            ->orderByRaw('embedding <=> ?::vector', [$vector])
            ->limit(12)
            ->get();

        return response()->json([
            'products' => $this->formatProducts($products),
            'bundles' => $this->formatBundles($bundles),
            'brands' => $this->formatBrands($brands),
            'categories' => $this->formatCategories($categories),
        ]);
    }

    /** @param Collection<int, Product> $products */
    private function formatProducts(Collection $products): array
    {
        return $products->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'image_url' => $p->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            'price' => (float) $p->price,
            'sale_price' => $p->sale_price ? (float) $p->sale_price : null,
            'sale_percentage' => $p->sale_percentage ? (float) $p->sale_percentage : null,
            'category' => $p->category?->name,
        ])->all();
    }

    /** @param Collection<int, Bundle> $bundles */
    private function formatBundles(Collection $bundles): array
    {
        return $bundles->map(fn (Bundle $b) => [
            'id' => $b->id,
            'slug' => $b->slug,
            'name' => $b->name,
            'description' => null,
            'image_url' => $b->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            'thumbnail_url' => $b->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            'price' => (float) $b->price,
            'sale_price' => $b->sale_price ? (float) $b->sale_price : null,
            'sale_percentage' => $b->sale_percentage ? (float) $b->sale_percentage : null,
            'disabled_at' => null,
            'is_active' => $b->is_active,
            'products' => [],
            'created_at' => $b->created_at?->toDateTimeString(),
        ])->all();
    }

    /** @param Collection<int, Brand> $brands */
    private function formatBrands(Collection $brands): array
    {
        return $brands->map(fn (Brand $b) => [
            'id' => $b->id,
            'name' => $b->name,
            'slug' => $b->slug,
            'thumbnail_url' => $b->getFirstMediaUrl('logo', 'thumbnail') ?: null,
        ])->all();
    }

    /** @param Collection<int, Category> $categories */
    private function formatCategories(Collection $categories): array
    {
        return $categories->map(fn (Category $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'thumbnail_url' => $c->getFirstMediaUrl('image', 'thumbnail') ?: null,
        ])->all();
    }

    /** @return array{products: array<empty>, bundles: array<empty>, brands: array<empty>, categories: array<empty>} */
    private function emptyResults(): array
    {
        return ['products' => [], 'bundles' => [], 'brands' => [], 'categories' => []];
    }
}
