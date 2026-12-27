<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function show(Product $product): Response
    {
        $product->load(['media', 'category', 'brand.media', 'productType']);

        return Inertia::render('web/ProductDetail', [
            'product' => ProductResource::make($product)->resolve(),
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

        $products = $query->paginate(24)->withQueryString();

        $allBrands = Brand::active()
            ->whereHas('products', fn ($q) => $q->where('is_available', true))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $allCategories = Category::active()
            ->whereHas('products', fn ($q) => $q->where('is_available', true))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $carouselBrands = Brand::active()
            ->whereHas('products', fn ($q) => $q->where('is_available', true))
            ->with('media')
            ->orderBy('name')
            ->get();

        $carouselCategories = Category::active()
            ->whereHas('products', fn ($q) => $q->where('is_available', true))
            ->with('media')
            ->orderBy('name')
            ->get();

        return Inertia::render('web/Catalog', [
            'products' => ProductResource::collection($products),
            'brands' => $allBrands,
            'categories' => $allCategories,
            'carouselBrands' => BrandResource::collection($carouselBrands)->resolve(),
            'carouselCategories' => CategoryResource::collection($carouselCategories)->resolve(),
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
