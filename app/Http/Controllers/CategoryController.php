<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $typeId  = (int) $request->query('tipo', 1);
        $filters = $request->only(['search', 'is_active']);

        $query = Category::withCount('products')
            ->where('product_type_id', $typeId)
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn ($q) => $q->where('is_active', $filters['is_active'] === '1')
            )
            ->ordered();

        $stats = [
            'total'    => Category::where('product_type_id', $typeId)->count(),
            'active'   => Category::where('product_type_id', $typeId)->where('is_active', true)->count(),
            'inactive' => Category::where('product_type_id', $typeId)->where('is_active', false)->count(),
        ];

        return Inertia::render('categories/Index', [
            'categories' => CategoryResource::collection($query->paginate(15)),
            'filters'    => $filters,
            'stats'      => $stats,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $typeId = (int) $request->query('tipo', 1);
        Category::create(array_merge($request->validated(), ['product_type_id' => $typeId]));

        return redirect()->route('categories.index');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $typeId = (int) $request->query('tipo', 1);
        $category->update(array_merge($request->validated(), ['product_type_id' => $typeId]));

        return redirect()->route('categories.index');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('categories.index');
    }
}
