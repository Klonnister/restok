<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductTypeRequest;
use App\Http\Resources\ProductTypeResource;
use App\Models\ProductType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        if (! $request->user()->can('tipos.create')) {
            return back()->with('error', 'No tienes permiso para crear tipos de producto.');
        }

        ProductType::create($request->validated());

        return redirect()->route('product-types.index');
    }

    public function update(ProductTypeRequest $request, ProductType $productType): RedirectResponse
    {
        if (! $request->user()->can('tipos.update')) {
            return back()->with('error', 'No tienes permiso para editar tipos de producto.');
        }

        $productType->update($request->validated());

        return redirect()->route('product-types.index');
    }

    public function destroy(ProductType $productType, Request $request): RedirectResponse
    {
        if (! $request->user()->can('tipos.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar tipos de producto.');
        }

        $productType->delete();

        return redirect()->route('product-types.index');
    }
}
