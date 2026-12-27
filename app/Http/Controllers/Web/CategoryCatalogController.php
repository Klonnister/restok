<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryCatalogController extends Controller
{
    public function index(Request $request, Category $category): Response
    {
        $selectedBrands = array_values(array_filter(explode(',', $request->input('marca', ''))));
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
            ->where('category_id', $category->id);

        if ($available) {
            $query->available();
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

        $filterBrands = Brand::active()
            ->whereHas('products', fn ($q) => $q->where('category_id', $category->id)->where('is_available', true))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $carouselBrands = Brand::active()
            ->whereHas('products', fn ($q) => $q->where('category_id', $category->id)->where('is_available', true))
            ->with('media')
            ->orderBy('name')
            ->get();

        return Inertia::render('web/Category', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ],
            'products' => ProductResource::collection($products),
            'brands' => $filterBrands,
            'carouselBrands' => BrandResource::collection($carouselBrands)->resolve(),
            'filters' => [
                'search' => $searchQuery,
                'categories' => [],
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
