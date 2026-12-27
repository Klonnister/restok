<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\BundleResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $brands = Brand::active()
            ->whereHas('products', fn ($q) => $q->where('is_available', true))
            ->with('media')
            ->orderBy('name')
            ->get();

        $categories = Category::active()
            ->whereHas('products', fn ($q) => $q->where('is_available', true))
            ->with('media')
            ->orderBy('name')
            ->get();

        $products = Product::available()
            ->with(['media', 'category', 'brand', 'productType'])
            ->orderBy('name')
            ->limit(20)
            ->get();

        $bundles = Bundle::where('is_active', true)
            ->with(['media', 'products.media'])
            ->orderBy('name')
            ->limit(20)
            ->get();

        return Inertia::render('web/Home', [
            'brands' => BrandResource::collection($brands)->resolve(),
            'categories' => CategoryResource::collection($categories)->resolve(),
            'products' => ProductResource::collection($products)->resolve(),
            'bundles' => BundleResource::collection($bundles)->resolve(),
        ]);
    }
}
