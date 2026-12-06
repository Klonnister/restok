<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Brands/Index', [
            'brands' => BrandResource::collection(Brand::with('media')->orderBy('name')->get())->resolve(),
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $brand = Brand::create($request->safe()->except('image'));

        if ($request->hasFile('image')) {
            $brand->addMediaFromRequest('image')->toMediaCollection('logo');
        }

        return redirect()->route('brands.index');
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $brand->update($request->safe()->except('image'));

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
