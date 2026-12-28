<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'sale_price' => $this->sale_price ? (float) $this->sale_price : null,
            'sale_percentage' => $this->sale_percentage ? (float) $this->sale_percentage : null,
            'is_available' => $this->is_available,
            'image_url' => $this->getFirstMediaUrl('cover', 'cover') ?: null,
            'thumbnail_url' => $this->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            'category' => $this->category
                ? ['id' => $this->category->id, 'name' => $this->category->name]
                : null,
            'brand' => $this->brand
                ? [
                    'id' => $this->brand->id,
                    'name' => $this->brand->name,
                    'logo_url' => $this->brand->getFirstMediaUrl('logo', 'thumbnail') ?: null,
                ]
                : null,
            'product_type' => [
                'id' => $this->productType->id,
                'name' => $this->productType->name,
            ],
            'bundles_count' => (int) ($this->active_bundles_count ?? 0),
            'active_bundles' => $this->whenLoaded('bundles', fn () => $this->bundles->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values()),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
