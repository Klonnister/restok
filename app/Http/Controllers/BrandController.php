<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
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
        $filters = $request->only(['search', 'is_active']);
        $search = $filters['search'] ?? '';

        $query = Brand::with('media')
            ->where('product_type_id', $typeId)
            ->when($search, function ($q) use ($search) {
                $hasExact = (clone $q)->where('name', 'like', "%{$search}%")->exists();
                if ($hasExact) {
                    $q->where('name', 'like', "%{$search}%");
                } else {
                    $ids = $this->embeddingSearch->search(Brand::class, $search);
                    $q->whereIn('id', $ids);
                }
            })
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn ($q) => $q->where('is_active', $filters['is_active'] === '1')
            )
            ->orderBy('name');

        $stats = [
            'total' => Brand::where('product_type_id', $typeId)->count(),
            'active' => Brand::where('product_type_id', $typeId)->where('is_active', true)->count(),
            'inactive' => Brand::where('product_type_id', $typeId)->where('is_active', false)->count(),
        ];

        return Inertia::render('Brands/Index', [
            'brands' => BrandResource::collection($query->paginate(15)),
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        if (! $request->user()->can('brands.create')) {
            return back()->with('error', 'No tienes permiso para crear brands.');
        }

        $typeId = (int) $request->query('tipo', 1);
        $brand = Brand::create(array_merge($request->safe()->except('image'), ['product_type_id' => $typeId]));

        if ($request->hasFile('image')) {
            $brand->addMediaFromRequest('image')->toMediaCollection('logo');
        }

        return redirect()->route('brands.index');
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        if (! $request->user()->can('brands.update')) {
            return back()->with('error', 'No tienes permiso para editar brands.');
        }

        $typeId = (int) $request->query('tipo', 1);
        $brand->update(array_merge($request->safe()->except('image'), ['product_type_id' => $typeId]));

        if ($request->hasFile('image')) {
            $brand->addMediaFromRequest('image')->toMediaCollection('logo');
        }

        return redirect()->route('brands.index');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if (! auth()->user()->can('brands.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar brands.');
        }

        $brand->delete();

        return redirect()->route('brands.index');
    }
}
