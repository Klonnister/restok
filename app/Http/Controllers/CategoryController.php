<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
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
        $filters = $request->only(['search', 'is_active']);
        $search = $filters['search'] ?? '';

        $query = Category::withCount('products')->with('media')
            ->where('product_type_id', $typeId)
            ->when($search, function ($q) use ($search) {
                $hasExact = (clone $q)->where('name', 'like', "%{$search}%")->exists();
                if ($hasExact) {
                    $q->where('name', 'like', "%{$search}%");
                } else {
                    $ids = $this->embeddingSearch->search(Category::class, $search);
                    $q->whereIn('id', $ids);
                }
            })
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn ($q) => $q->where('is_active', $filters['is_active'] === '1')
            )
            ->ordered();

        $stats = [
            'total' => Category::where('product_type_id', $typeId)->count(),
            'active' => Category::where('product_type_id', $typeId)->where('is_active', true)->count(),
            'inactive' => Category::where('product_type_id', $typeId)->where('is_active', false)->count(),
        ];

        return Inertia::render('categories/Index', [
            'categories' => CategoryResource::collection($query->paginate(15)),
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        if (! $request->user()->can('categories.create')) {
            return back()->with('error', 'No tienes permiso para crear categorías.');
        }

        $typeId = (int) $request->query('tipo', 1);
        $category = Category::create(array_merge($request->safe()->except('image'), ['product_type_id' => $typeId]));

        if ($request->hasFile('image')) {
            $category->addMediaFromRequest('image')->toMediaCollection('image');
        }

        return redirect()->route('categories.index');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        if (! $request->user()->can('categories.update')) {
            return back()->with('error', 'No tienes permiso para editar categorías.');
        }

        $typeId = (int) $request->query('tipo', 1);
        $category->update(array_merge($request->safe()->except('image'), ['product_type_id' => $typeId]));

        if ($request->hasFile('image')) {
            $category->addMediaFromRequest('image')->toMediaCollection('image');
        }

        return redirect()->route('categories.index');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if (! auth()->user()->can('categories.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar categorías.');
        }

        $category->delete();

        return redirect()->route('categories.index');
    }
}
