<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductTypeRequest;
use App\Http\Resources\ProductTypeResource;
use App\Models\ProductType;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductTypeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('product-types/Index', [
            'productTypes' => ProductTypeResource::collection(ProductType::orderBy('name')->get())->resolve(),
        ]);
    }

    public function store(ProductTypeRequest $request): RedirectResponse
    {
        ProductType::create($request->validated());

        return redirect()->route('product-types.index');
    }

    public function update(ProductTypeRequest $request, ProductType $productType): RedirectResponse
    {
        $productType->update($request->validated());

        return redirect()->route('product-types.index');
    }

    public function destroy(ProductType $productType): RedirectResponse
    {
        $productType->delete();

        return redirect()->route('product-types.index');
    }
}
