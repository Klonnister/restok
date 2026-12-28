<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BundleResource extends JsonResource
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
            'image_url' => $this->getFirstMediaUrl('cover', 'cover') ?: null,
            'thumbnail_url' => $this->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            'price' => (float) $this->price,
            'sale_price' => $this->sale_price ? (float) $this->sale_price : null,
            'sale_percentage' => $this->sale_percentage ? (float) $this->sale_percentage : null,
            'disabled_at' => $this->disabled_at?->toIso8601String(),
            'is_active' => $this->is_active,
            'products' => $this->products->map(fn ($p) => [
                'id' => $p->id,
                'slug' => $p->slug,
                'name' => $p->name,
                'quantity' => $p->pivot->quantity,
                'thumbnail_url' => $p->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            ]),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
