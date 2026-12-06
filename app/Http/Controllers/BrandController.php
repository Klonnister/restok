<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function index(Request $request): Response
    {
        $typeId = (int) $request->query('tipo', 1);

        return Inertia::render('Brands/Index', [
            'brands' => BrandResource::collection(
                Brand::with('media')->where('product_type_id', $typeId)->orderBy('name')->get()
            )->resolve(),
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $typeId = (int) $request->query('tipo', 1);
        $brand  = Brand::create(array_merge($request->safe()->except('image'), ['product_type_id' => $typeId]));

        if ($request->hasFile('image')) {
            $brand->addMediaFromRequest('image')->toMediaCollection('logo');
        }

        return redirect()->route('brands.index');
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $typeId = (int) $request->query('tipo', 1);
        $brand->update(array_merge($request->safe()->except('image'), ['product_type_id' => $typeId]));

        if ($request->hasFile('image')) {
            $brand->addMediaFromRequest('image')->toMediaCollection('logo');
        }

        return redirect()->route('brands.index');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $brand->delete();

        return redirect()->route('brands.index');
    }
}
