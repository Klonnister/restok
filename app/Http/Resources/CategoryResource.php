<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_type_id' => $this->product_type_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'products_count' => $this->whenCounted('products'),
            'image_url' => $this->getFirstMediaUrl('image', 'cover') ?: null,
            'thumbnail_url' => $this->getFirstMediaUrl('image', 'thumbnail') ?: null,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
