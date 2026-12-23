<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\AI\EmbeddingSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private readonly EmbeddingSearchService $embeddingSearch) {}

    public function index(Request $request): Response
    {
        $typeId = (int) $request->query('tipo', 1);
        $filters = $request->only(['search', 'category_id', 'is_available']);
        $search = $filters['search'] ?? '';

        $query = Product::with('category', 'brand', 'productType', 'media')
            ->where('product_type_id', $typeId)
            ->when($search, function ($q) use ($search) {
                $hasExact = (clone $q)->where('name', 'like', "%{$search}%")->exists();
                if ($hasExact) {
                    $q->where('name', 'like', "%{$search}%");
                } else {
                    $ids = $this->embeddingSearch->search(Product::class, $search);
                    $q->whereIn('id', $ids);
                }
            })
            ->when(
                isset($filters['category_id']) && $filters['category_id'] !== '',
                fn ($q) => $q->where('category_id', $filters['category_id'])
            )
            ->when(
                isset($filters['is_available']) && $filters['is_available'] !== '',
                fn ($q) => $q->where('is_available', $filters['is_available'] === '1')
            )
            ->ordered();

        $stats = [
            'total' => Product::where('product_type_id', $typeId)->count(),
            'available' => Product::where('product_type_id', $typeId)->where('is_available', true)->count(),
            'unavailable' => Product::where('product_type_id', $typeId)->where('is_available', false)->count(),
        ];

        return Inertia::render('Products/Index', [
            'products' => ProductResource::collection($query->paginate(15)),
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

        $typeId = (int) $request->query('tipo', 1);
        $product = Product::create(array_merge(
            $request->safe()->except('image'),
            ['product_type_id' => $typeId]
        ));

        if ($request->hasFile('image')) {
            $product->addMediaFromRequest('image')->toMediaCollection('cover');
        }

        return redirect()->route('products.index');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        if (! $request->user()->can('products.update')) {
            return back()->with('error', 'No tienes permiso para editar products.');
        }

        $typeId = (int) $request->query('tipo', 1);
        $product->update(array_merge(
            $request->safe()->except('image'),
            ['product_type_id' => $typeId]
        ));

        if ($request->hasFile('image')) {
            $product->addMediaFromRequest('image')->toMediaCollection('cover');
        }

        return redirect()->route('products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (! auth()->user()->can('products.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar products.');
        }

        $product->delete();

        return redirect()->route('products.index');
    }

    // JSON endpoints (read-only, for future use)

    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q', '');

        if (strlen($q) < 3) {
            return response()->json([]);
        }

        $products = Product::where('name', 'like', "%{$q}%")
            ->select('id', 'name')
            ->with('media')
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json($products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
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
