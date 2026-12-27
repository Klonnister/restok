<?php

namespace App\Http\Controllers;

use App\Http\Requests\BundleRequest;
use App\Http\Resources\BundleResource;
use App\Models\Bundle;
use App\Services\AI\EmbeddingSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BundleController extends Controller
{
    public function __construct(private readonly EmbeddingSearchService $embeddingSearch) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'is_active', 'on_sale', 'price_min', 'price_max', 'sort_by', 'sort_dir', 'date_from', 'date_to']);
        $search = $filters['search'] ?? '';

        $sortBy = in_array($filters['sort_by'] ?? '', ['name', 'price', 'created_at']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Bundle::with('products.media', 'media')
            ->when($search, function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->where(function ($inner) use ($search) {
                        $inner->where('id', (int) $search)
                            ->orWhere('name', 'ilike', "%{$search}%");
                    });
                } else {
                    $hasExact = (clone $q)->where('name', 'ilike', "%{$search}%")->exists();
                    if ($hasExact) {
                        $q->where('name', 'ilike', "%{$search}%");
                    } else {
                        $ids = $this->embeddingSearch->search(Bundle::class, $search);
                        $q->whereIn('id', $ids);
                    }
                }
            })
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn ($q) => $q->where('is_active', $filters['is_active'] === '1')
            )
            ->when(
                isset($filters['on_sale']) && $filters['on_sale'] !== '',
                fn ($q) => $filters['on_sale'] === '1'
                    ? $q->whereNotNull('sale_price')
                    : $q->whereNull('sale_price')
            )
            ->when(
                isset($filters['price_min']) && $filters['price_min'] !== '',
                fn ($q) => $q->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $filters['price_min']])
            )
            ->when(
                isset($filters['price_max']) && $filters['price_max'] !== '',
                fn ($q) => $q->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $filters['price_max']])
            )
            ->when($filters['date_from'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'desc');

        $stats = [
            'total' => Bundle::count(),
            'active' => Bundle::where('is_active', true)->count(),
            'inactive' => Bundle::where('is_active', false)->count(),
        ];

        return Inertia::render('bundles/Index', [
            'bundles' => BundleResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function store(BundleRequest $request): RedirectResponse
    {
        if (! $request->user()->can('bundles.create')) {
            return back()->with('error', 'No tienes permiso para crear combos.');
        }

        $bundle = Bundle::create($this->resolveData($request));
        $bundle->products()->sync($this->syncData($request->products));

        if ($request->hasFile('image')) {
            $bundle->addMediaFromRequest('image')->toMediaCollection('cover');
        }

        return redirect()->back();
    }

    public function update(BundleRequest $request, Bundle $bundle): RedirectResponse
    {
        if (! $request->user()->can('bundles.update')) {
            return back()->with('error', 'No tienes permiso para editar combos.');
        }

        $bundle->update($this->resolveData($request));
        $bundle->products()->sync($this->syncData($request->products));

        if ($request->hasFile('image')) {
            $bundle->clearMediaCollection('cover');
            $bundle->addMediaFromRequest('image')->toMediaCollection('cover');
        }

        return redirect()->back();
    }

    public function updateStatus(Bundle $bundle, Request $request): RedirectResponse
    {
        if (! $request->user()->can('bundles.update')) {
            return back()->with('error', 'No tienes permiso para editar combos.');
        }

        $bundle->update(['is_active' => $request->boolean('is_active')]);

        if ($request->boolean('is_active')) {
            $bundle->update(['disabled_at' => null]);
        } else {
            $bundle->update(['disabled_at' => $bundle->disabled_at ?? now()]);
        }

        return redirect()->back();
    }

    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q', '');

        if (strlen($q) < 4) {
            return response()->json([]);
        }

        $bundles = Bundle::where('is_active', true)
            ->where('name', 'ilike', "%{$q}%")
            ->select('id', 'name', 'price', 'sale_price', 'sale_percentage')
            ->with('media')
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json($bundles->map(fn ($b) => [
            'id' => $b->id,
            'name' => $b->name,
            'price' => (float) $b->price,
            'sale_price' => $b->sale_price ? (float) $b->sale_price : null,
            'sale_percentage' => $b->sale_percentage ? (float) $b->sale_percentage : null,
            'thumbnail_url' => $b->getFirstMediaUrl('cover', 'thumbnail') ?: null,
        ]));
    }

    public function destroy(Bundle $bundle, Request $request): RedirectResponse
    {
        if (! $request->user()->can('bundles.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar combos.');
        }

        $bundle->delete();

        return redirect()->back();
    }

    private function resolveData(BundleRequest $request): array
    {
        $data = $request->safe()->except(['products', 'image']);

        if ($request->boolean('is_active')) {
            $data['is_active'] = true;
            $data['disabled_at'] = null;
        } else {
            $data['is_active'] = false;
            $data['disabled_at'] = $data['disabled_at'] ?? now();
        }

        return $data;
    }

    /** @param array<array{product_id: int, quantity: int}> $products */
    private function syncData(array $products): array
    {
        return collect($products)
            ->mapWithKeys(fn ($p) => [$p['product_id'] => ['quantity' => $p['quantity']]])
            ->toArray();
    }
}
