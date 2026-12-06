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
            'id'          => $this->id,
            'name'        => $this->name,
            'price'       => (float) $this->price,
            'disabled_at' => $this->disabled_at?->toIso8601String(),
            'is_active'   => $this->is_active,
            'products'    => $this->products->map(fn ($p) => [
                'id'            => $p->id,
                'name'          => $p->name,
                'quantity'      => $p->pivot->quantity,
                'thumbnail_url' => $p->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            ]),
        ];
    }
}
