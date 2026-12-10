<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'icon' => $this->icon,
            'accepts_orders' => $this->accepts_orders,
            'accepts_brand' => $this->accepts_brand,
            'accepts_category' => $this->accepts_category,
            'accepts_dine_in' => $this->accepts_dine_in,
            'name' => $this->name,
        ];
    }
}
