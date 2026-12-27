<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $selectedCategories = array_values(array_filter(explode(',', $request->input('categoria', ''))));
        $selectedBrands = array_values(array_filter(explode(',', $request->input('marca', ''))));
        $sale = $request->boolean('oferta');
        $available = $request->input('disponibilidad', '1') !== '0';
        $minPrice = $request->filled('precio_min') ? (float) $request->input('precio_min') : null;
        $maxPrice = $request->filled('precio_max') ? (float) $request->input('precio_max') : null;
        $sort = in_array($request->input('orden'), ['name', 'price']) ? $request->input('orden') : 'name';
        $sortDir = $request->input('orden_dir') === 'desc' ? 'desc' : 'asc';
        $searchQuery = trim($request->input('buscar', ''));

        // Laravel's paginator reads "page" by default; map "pagina" to it
        $request->merge(['page' => $request->input('pagina', 1)]);

        $query = Product::query()->with(['media', 'category', 'brand', 'productType']);

        if ($available) {
            $query->available();
        }

        if (! empty($selectedCategories)) {
            $query->whereHas('category', fn ($q) => $q->whereIn('slug', $selectedCategories));
        }

        if (! empty($selectedBrands)) {
            $query->whereHas('brand', fn ($q) => $q->whereIn('slug', $selectedBrands));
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

        $products = $query->paginate(12)->withQueryString();

        $allBrands = Brand::active()->orderBy('name')->get(['id', 'name', 'slug']);
        $allCategories = Category::active()->orderBy('name')->get(['id', 'name', 'slug']);

        return Inertia::render('web/Catalog', [
            'products' => ProductResource::collection($products),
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
