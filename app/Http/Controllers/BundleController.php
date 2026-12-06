<?php

namespace App\Http\Controllers;

use App\Http\Requests\BundleRequest;
use App\Http\Resources\BundleResource;
use App\Models\Bundle;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BundleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('bundles/Index', [
            'bundles' => BundleResource::collection(Bundle::with('products.media')->orderBy('name')->get())->resolve(),
        ]);
    }

    public function store(BundleRequest $request): RedirectResponse
    {
        $bundle = Bundle::create($this->resolveData($request));
        $bundle->products()->sync($this->syncData($request->products));

        return redirect()->route('bundles.index');
    }

    public function update(BundleRequest $request, Bundle $bundle): RedirectResponse
    {
        $bundle->update($this->resolveData($request));
        $bundle->products()->sync($this->syncData($request->products));

        return redirect()->route('bundles.index');
    }

    public function destroy(Bundle $bundle): RedirectResponse
    {
        $bundle->delete();

        return redirect()->route('bundles.index');
    }

    private function resolveData(BundleRequest $request): array
    {
        $data = $request->safe()->except('products');

        if ($request->boolean('is_active')) {
            $data['is_active']   = true;
            $data['disabled_at'] = null;
        } else {
            $data['is_active']   = false;
            $data['disabled_at'] = $data['disabled_at'] ?? now();
        }

        return $data;
    }

    /** @param array<array{product_id: int, quantity: int}> $products */
    private function syncData(array $products): array
    {
        return collect($products)
            ->mapWithKeys(fn ($p) => [$p['product_id'] => ['quantity' => $p['quantity']]])
            ->toArray();
    }
}
