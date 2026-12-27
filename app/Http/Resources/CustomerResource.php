<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'status' => $this->status,
            'notes' => $this->notes,
            'orders_count' => $this->orders_count ?? 0,
            'bg_color' => $this->bg_color,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
