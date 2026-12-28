<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DescriptionImageController extends Controller
{
    public function storeProduct(Request $request, Product $product): JsonResponse
    {
        if (! $request->user()->can('products.update')) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $media = $product
            ->addMediaFromRequest('image')
            ->toMediaCollection('description_images');

        return response()->json(['url' => $media->getUrl('web')]);
    }

    public function storeBundle(Request $request, Bundle $bundle): JsonResponse
    {
        if (! $request->user()->can('bundles.update')) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $media = $bundle
            ->addMediaFromRequest('image')
            ->toMediaCollection('description_images');

        return response()->json(['url' => $media->getUrl('web')]);
    }
}
