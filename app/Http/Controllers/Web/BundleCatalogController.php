<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\BundleResource;
use App\Models\Brand;
use App\Models\Bundle;
use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BundleCatalogController extends Controller
{
    public function show(Bundle $bundle): Response
    {
        $bundle->load(['media', 'products.media']);

        return Inertia::render('web/BundleDetail', [
            'bundle' => BundleResource::make($bundle)->resolve(),
        ]);
    }

    public function index(Request $request): Response
    {
        $selectedCategories = array_values(array_filter(explode(',', $request->input('categoria', ''))));
        $selectedBrands = array_values(array_filter(explode(',', $request->input('marca', ''))));
        $sale = $request->boolean('oferta');
        $available = $request->input('disponibilidad') === '1';
        $minPrice = $request->filled('precio_min') ? (float) $request->input('precio_min') : null;
        $maxPrice = $request->filled('precio_max') ? (float) $request->input('precio_max') : null;
        $sort = in_array($request->input('orden'), ['name', 'price']) ? $request->input('orden') : 'name';
        $sortDir = $request->input('orden_dir') === 'desc' ? 'desc' : 'asc';
        $searchQuery = trim($request->input('buscar', ''));

        $request->merge(['page' => $request->input('pagina', 1)]);

        $query = Bundle::query()->with(['media', 'products.media']);

        if ($available) {
            $query->where('is_active', true);
        }

        if (! empty($selectedCategories)) {
            $query->whereHas('products', fn ($q) => $q->whereHas('category', fn ($q2) => $q2->whereIn('slug', $selectedCategories)));
        }

        if (! empty($selectedBrands)) {
            $query->whereHas('products', fn ($q) => $q->whereHas('brand', fn ($q2) => $q2->whereIn('slug', $selectedBrands)));
        }

        if ($sale) {
            $query->where(fn ($q) => $q->whereNotNull('sale_price')->orWhereNotNull('sale_percentage'));
        }

        if ($minPrice !== null) {
            $query->where('price', '>=', $minPrice);
        }

        if ($maxPrice !== null) {
            $query->where('price', '<=', $maxPrice);
        }

        if ($searchQuery !== '') {
            $query->where(fn ($q) => $q
                ->where('name', 'ilike', "%{$searchQuery}%")
                ->orWhere('description', 'ilike', "%{$searchQuery}%")
            );
        }

        $query->orderBy($sort, $sortDir);

        $bundles = $query->paginate(24)->withQueryString();

        $allBrands = Brand::active()
            ->whereHas('products', fn ($q) => $q->whereHas('bundles', fn ($q2) => $q2->where('is_active', true)))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $allCategories = Category::active()
            ->whereHas('products', fn ($q) => $q->whereHas('bundles', fn ($q2) => $q2->where('is_active', true)))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('web/Bundles', [
            'bundles' => BundleResource::collection($bundles),
            'brands' => $allBrands,
            'categories' => $allCategories,
            'filters' => [
                'search' => $searchQuery,
                'categories' => $selectedCategories,
                'brands' => $selectedBrands,
                'sale' => $sale,
                'available' => $available,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'sort' => $sort,
                'sort_dir' => $sortDir,
            ],
        ]);
    }
}
