<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $typeId = (int) $request->query('tipo', 1);
        $filters = $request->only(['search', 'category_id', 'brand_id', 'is_available', 'on_sale', 'price_min', 'price_max', 'sort_by', 'sort_dir', 'date_from', 'date_to']);
        $search = $filters['search'] ?? '';

        $sortBy = in_array($filters['sort_by'] ?? '', ['name', 'price', 'created_at']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Product::with([
            'category',
            'brand',
            'productType',
            'media',
            'bundles' => fn ($q) => $q->select('bundles.id', 'bundles.name'),
        ])
            ->withCount(['bundles as active_bundles_count'])
            ->where('product_type_id', $typeId)
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%");
                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            }))
            ->when(
                isset($filters['category_id']) && $filters['category_id'] !== '',
                fn ($q) => $q->where('category_id', $filters['category_id'])
            )
            ->when(
                isset($filters['brand_id']) && $filters['brand_id'] !== '',
                fn ($q) => $q->where('brand_id', $filters['brand_id'])
            )
            ->when(
                isset($filters['is_available']) && $filters['is_available'] !== '',
                fn ($q) => $q->where('is_available', $filters['is_available'] === '1')
            )
            ->when(
                isset($filters['on_sale']) && $filters['on_sale'] !== '',
                fn ($q) => $filters['on_sale'] === '1'
                    ? $q->whereNotNull('sale_price')
                    : $q->whereNull('sale_price')
            )
            ->when(
                isset($filters['price_min']) && $filters['price_min'] !== '',
                fn ($q) => $q->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $filters['price_min']])
            )
            ->when(
                isset($filters['price_max']) && $filters['price_max'] !== '',
                fn ($q) => $q->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $filters['price_max']])
            )
            ->when($filters['date_from'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'desc');

        $stats = [
            'total' => Product::where('product_type_id', $typeId)->count(),
            'available' => Product::where('product_type_id', $typeId)->where('is_available', true)->count(),
            'unavailable' => Product::where('product_type_id', $typeId)->where('is_available', false)->count(),
        ];

        return Inertia::render('Products/Index', [
            'products' => ProductResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
            'categories' => Category::active()->where('product_type_id', $typeId)->ordered()->get(['id', 'name']),
            'brands' => Brand::active()->where('product_type_id', $typeId)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        if (! $request->user()->can('products.create')) {
            return back()->with('error', 'No tienes permiso para crear products.');
        }

        $product_type_id = (int) $request->input('product_type_id', 1);

        $product = Product::create(array_merge(
            $request->safe()->except('image'),
            ['product_type_id' => $product_type_id]
        ));

        if ($request->hasFile('image')) {
            $product->addMediaFromRequest('image')->toMediaCollection('cover');
        }

        return redirect()->back();
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        if (! $request->user()->can('products.update')) {
            return back()->with('error', 'No tienes permiso para editar products.');
        }

        $product->update($request->safe()->except('image'));

        if ($request->hasFile('image')) {
            $product->clearMediaCollection('cover');
            $product->addMediaFromRequest('image')->toMediaCollection('cover');
        }

        return redirect()->back();
    }

    public function updateAvailability(Product $product, Request $request): RedirectResponse
    {
        if (! $request->user()->can('products.update')) {
            return back()->with('error', 'No tienes permiso para editar products.');
        }

        $isAvailable = $request->boolean('is_available');

        if (! $isAvailable && $request->boolean('deactivate_bundles')) {
            $product->bundles()->where('is_active', true)->update([
                'is_active' => false,
                'disabled_at' => now(),
            ]);
        }

        $product->update(['is_available' => $isAvailable]);

        return redirect()->back();
    }

    public function destroy(Product $product, Request $request): RedirectResponse
    {
        if (! $request->user()->can('products.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar products.');
        }

        $bundles = $product->bundles()->get(['bundles.id', 'bundles.name']);

        if ($bundles->isNotEmpty()) {
            $list = $bundles->map(fn ($b) => "Combo #{$b->id} ({$b->name})")->join(', ');

            return back()->withErrors([
                'bundles' => "El producto aún está incluido en: {$list}. Elimínalo de esos combos antes de borrarlo.",
            ]);
        }

        $product->delete();

        return redirect()->back();
    }

    // JSON endpoints (read-only, for future use)

    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q', '');

        if (strlen($q) < 3) {
            return response()->json([]);
        }

        $products = Product::where('is_available', true)
            ->where('name', 'ilike', "%{$q}%")
            ->select('id', 'name', 'price', 'sale_price')
            ->with('media')
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json($products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'price' => (float) $p->price,
            'sale_price' => $p->sale_price ? (float) $p->sale_price : null,
            'thumbnail_url' => $p->getFirstMediaUrl('cover', 'thumbnail') ?: null,
        ]));
    }

    public function list(): AnonymousResourceCollection
    {
        return ProductResource::collection(
            Product::with('category', 'productType')->ordered()->get()
        );
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('category', 'productType'));
    }
}
