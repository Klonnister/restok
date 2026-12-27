<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BrandCatalogController extends Controller
{
    public function index(Request $request, Brand $brand): Response
    {
        $selectedCategories = array_values(array_filter(explode(',', $request->input('categoria', ''))));
        $sale = $request->boolean('oferta');
        $available = $request->input('disponibilidad') === '1';
        $minPrice = $request->filled('precio_min') ? (float) $request->input('precio_min') : null;
        $maxPrice = $request->filled('precio_max') ? (float) $request->input('precio_max') : null;
        $sort = in_array($request->input('orden'), ['name', 'price']) ? $request->input('orden') : 'name';
        $sortDir = $request->input('orden_dir') === 'desc' ? 'desc' : 'asc';
        $searchQuery = trim($request->input('buscar', ''));

        $request->merge(['page' => $request->input('pagina', 1)]);

        $query = Product::query()
            ->with(['media', 'category', 'brand', 'productType'])
            ->where('brand_id', $brand->id);

        if ($available) {
            $query->available();
        }

        if (! empty($selectedCategories)) {
            $query->whereHas('category', fn ($q) => $q->whereIn('slug', $selectedCategories));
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

        $filterCategories = Category::active()
            ->whereHas('products', fn ($q) => $q->where('brand_id', $brand->id)->where('is_available', true))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $carouselCategories = Category::active()
            ->whereHas('products', fn ($q) => $q->where('brand_id', $brand->id)->where('is_available', true))
            ->orderBy('name')
            ->with('media')
            ->get();

        return Inertia::render('web/Brand', [
            'brand' => [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => $brand->slug,
                'logo_url' => $brand->getFirstMediaUrl('logo') ?: null,
            ],
            'products' => ProductResource::collection($products),
            'categories' => $filterCategories,
            'carouselCategories' => CategoryResource::collection($carouselCategories)->resolve(),
            'filters' => [
                'search' => $searchQuery,
                'categories' => $selectedCategories,
                'brands' => [],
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
