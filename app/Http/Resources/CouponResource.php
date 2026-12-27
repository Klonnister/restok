<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'discount_type' => $this->discount_type,
            'discount' => (float) $this->discount,
            'is_active' => $this->is_active,
            'max_uses' => $this->max_uses,
            'uses_count' => $this->uses_count,
            'is_valid' => $this->isValid(),
            'is_exhausted' => $this->isExhausted(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
