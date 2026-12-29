<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CartController extends Controller
{
    public function resolveProducts(Request $request): JsonResponse
    {
        $ids = $this->parseIds($request->query('ids', ''));

        $products = Product::with('media')
            ->whereIn('id', $ids)
            ->where('is_available', true)
            ->get();

        return response()->json($products->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'price' => (float) $p->price,
            'sale_price' => $p->sale_price ? (float) $p->sale_price : null,
            'sale_percentage' => $p->sale_percentage ? (int) $p->sale_percentage : null,
            'thumbnail_url' => $p->getFirstMediaUrl('cover', 'thumbnail') ?: null,
        ]));
    }

    public function resolveBundles(Request $request): JsonResponse
    {
        $ids = $this->parseIds($request->query('ids', ''));

        $bundles = Bundle::with('media')
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->get();

        return response()->json($bundles->map(fn (Bundle $b) => [
            'id' => $b->id,
            'name' => $b->name,
            'price' => (float) $b->price,
            'sale_price' => $b->sale_price ? (float) $b->sale_price : null,
            'sale_percentage' => $b->sale_percentage ? (int) $b->sale_percentage : null,
            'thumbnail_url' => $b->getFirstMediaUrl('cover', 'thumbnail') ?: null,
        ]));
    }

    private function parseIds(string $raw): Collection
    {
        return collect(explode(',', $raw))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(50)
            ->values();
    }
}
