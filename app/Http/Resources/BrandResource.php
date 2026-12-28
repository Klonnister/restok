<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'product_type_id' => $this->product_type_id,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'logo_url' => $this->getFirstMediaUrl('logo', 'cover') ?: null,
            'thumbnail_url' => $this->getFirstMediaUrl('logo', 'thumbnail') ?: null,
            'products_count' => $this->products_count ?? 0,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
