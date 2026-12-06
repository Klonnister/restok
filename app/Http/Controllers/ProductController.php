<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Products/Index', [
            'products' => ProductResource::collection(Product::with('category', 'productType', 'media')->ordered()->get())->resolve(),
            'categories'    => Category::active()->ordered()->get(['id', 'name']),
            'brands'        => Brand::active()->orderBy('name')->get(['id', 'name']),
            'product_types' => ProductType::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->safe()->except('image'));

        if ($request->hasFile('image')) {
            $product->addMediaFromRequest('image')->toMediaCollection('cover');
        }

        return redirect()->route('products.index');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->safe()->except('image'));

        if ($request->hasFile('image')) {
            $product->addMediaFromRequest('image')->toMediaCollection('cover');
        }

        return redirect()->route('products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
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
            'id'            => $p->id,
            'name'          => $p->name,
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
