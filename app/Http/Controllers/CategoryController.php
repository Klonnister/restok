<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Bundle;
use App\Models\Category;
use App\Services\AI\EmbeddingSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(private readonly EmbeddingSearchService $embeddingSearch) {}

    public function index(Request $request): Response
    {
        $typeId = (int) $request->query('tipo', 1);
        $filters = $request->only(['search', 'is_active', 'sort_by', 'sort_dir', 'date_from', 'date_to']);
        $search = $filters['search'] ?? '';

        $sortBy = in_array($filters['sort_by'] ?? '', ['name', 'created_at']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Category::withCount('products')->with('media')
            ->where('product_type_id', $typeId)
            ->when($search, function ($q) use ($search) {
                $hasExact = (clone $q)->where('name', 'ilike', "%{$search}%")->exists();
                if ($hasExact) {
                    $q->where('name', 'ilike', "%{$search}%");
                } else {
                    $ids = $this->embeddingSearch->search(Category::class, $search);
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
            'total' => Category::where('product_type_id', $typeId)->count(),
            'active' => Category::where('product_type_id', $typeId)->where('is_active', true)->count(),
            'inactive' => Category::where('product_type_id', $typeId)->where('is_active', false)->count(),
        ];

        return Inertia::render('categories/Index', [
            'categories' => CategoryResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        if (! $request->user()->can('categories.create')) {
            return back()->with('error', 'No tienes permiso para crear categorías.');
        }

        $typeId = (int) $request->input('product_type_id', 1);

        $category = Category::create(array_merge(
            $request->safe()->except('image'),
            ['product_type_id' => $typeId]
        ));

        if ($request->hasFile('image')) {
            $category->addMediaFromRequest('image')->toMediaCollection('image');
        }

        return redirect()->back();
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        if (! $request->user()->can('categories.update')) {
            return back()->with('error', 'No tienes permiso para editar categorías.');
        }

        $category->update($request->safe()->except('image'));

        if ($request->hasFile('image')) {
            $category->clearMediaCollection('image');
            $category->addMediaFromRequest('image')->toMediaCollection('image');
        }

        return redirect()->back();
    }

    public function updateStatus(Category $category, Request $request): RedirectResponse
    {
        if (! $request->user()?->can('categories.update')) {
            return back()->with('error', 'No tienes permiso para editar categorías.');
        }

        $isActive = $request->boolean('is_active');
        $category->update(['is_active' => $isActive]);

        if (! $isActive) {
            $category->products()->update(['is_available' => false]);
        }

        return redirect()->back();
    }

    public function destroy(Category $category, Request $request): RedirectResponse
    {
        if (! $request->user()?->can('categories.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar categorías.');
        }

        $productIds = $category->products()->pluck('products.id');

        if ($productIds->isNotEmpty()) {
            $conflictingBundles = Bundle::whereHas(
                'products',
                fn ($q) => $q->whereIn('products.id', $productIds)
            )->pluck('name');

            if ($conflictingBundles->isNotEmpty()) {
                $list = $conflictingBundles->map(fn ($name) => '"'.$name.'"')->implode(', ');

                return back()->withErrors([
                    'bundle_conflict' => "Los siguientes combos incluyen productos de esta categoría: {$list}. Retira los productos de estos combos antes de eliminar.",
                ]);
            }
        }

        $category->products()->each(fn ($product) => $product->delete());
        $category->delete();

        return redirect()->back();
    }
}
