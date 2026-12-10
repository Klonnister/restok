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
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'is_available' => $this->is_available,
            'image_url' => $this->getFirstMediaUrl('cover') ?: null,
            'category' => $this->category
                ? ['id' => $this->category->id, 'name' => $this->category->name]
                : null,
            'brand' => $this->brand
                ? ['id' => $this->brand->id, 'name' => $this->brand->name]
                : null,
            'product_type' => [
                'id' => $this->productType->id,
                'name' => $this->productType->name,
            ],
        ];
    }
}
