<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use App\Models\Bundle;
use App\Services\AI\EmbeddingSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function __construct(private readonly EmbeddingSearchService $embeddingSearch) {}

    public function index(Request $request): Response
    {
        $typeId = (int) $request->query('tipo', 1);
        $filters = $request->only(['search', 'is_active', 'sort_by', 'sort_dir', 'date_from', 'date_to']);
        $search = $filters['search'] ?? '';

        $sortBy = in_array($filters['sort_by'] ?? '', ['name', 'created_at']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Brand::with('media')->withCount('products')
            ->where('product_type_id', $typeId)
            ->when($search, function ($q) use ($search) {
                $hasExact = (clone $q)->where('name', 'ilike', "%{$search}%")->exists();
                if ($hasExact) {
                    $q->where('name', 'ilike', "%{$search}%");
                } else {
                    $ids = $this->embeddingSearch->search(Brand::class, $search);
                    $q->whereIn('id', $ids);
                }
            })
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn ($q) => $q->where('is_active', $filters['is_active'] === '1')
            )
            ->when($filters['date_from'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'desc');

        $stats = [
            'total' => Brand::where('product_type_id', $typeId)->count(),
            'active' => Brand::where('product_type_id', $typeId)->where('is_active', true)->count(),
            'inactive' => Brand::where('product_type_id', $typeId)->where('is_active', false)->count(),
        ];

        return Inertia::render('Brands/Index', [
            'brands' => BrandResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        if (! $request->user()->can('brands.create')) {
            return back()->with('error', 'No tienes permiso para crear marcas.');
        }

        $typeId = (int) $request->input('product_type_id', 1);

        $brand = Brand::create(array_merge(
            $request->safe()->except('image'),
            ['product_type_id' => $typeId]
        ));

        if ($request->hasFile('image')) {
            $brand->addMediaFromRequest('image')->toMediaCollection('logo');
        }

        return redirect()->back();
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        if (! $request->user()->can('brands.update')) {
            return back()->with('error', 'No tienes permiso para editar marcas.');
        }

        $brand->update($request->safe()->except('image'));

        if ($request->hasFile('image')) {
            $brand->clearMediaCollection('logo');
            $brand->addMediaFromRequest('image')->toMediaCollection('logo');
        }

        return redirect()->back();
    }

    public function updateStatus(Brand $brand, Request $request): RedirectResponse
    {
        if (! $request->user()?->can('brands.update')) {
            return back()->with('error', 'No tienes permiso para editar marcas.');
        }

        $isActive = $request->boolean('is_active');
        $brand->update(['is_active' => $isActive]);

        if (! $isActive) {
            $brand->products()->update(['is_available' => false]);
        }

        return redirect()->back();
    }

    public function destroy(Brand $brand, Request $request): RedirectResponse
    {
        if (! $request->user()?->can('brands.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar marcas.');
        }

        $productIds = $brand->products()->pluck('products.id');

        if ($productIds->isNotEmpty()) {
            $conflictingBundles = Bundle::whereHas(
                'products',
                fn ($q) => $q->whereIn('products.id', $productIds)
            )->pluck('name');

            if ($conflictingBundles->isNotEmpty()) {
                $list = $conflictingBundles->map(fn ($name) => '"'.$name.'"')->implode(', ');

                return back()->withErrors([
                    'bundle_conflict' => "Los siguientes combos incluyen productos de esta marca: {$list}. Retira los productos de estos combos antes de eliminar.",
                ]);
            }
        }

        $brand->products()->each(fn ($product) => $product->delete());
        $brand->delete();

        return redirect()->back();
    }
}
