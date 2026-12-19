<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer' => $this->customer
                ? ['id' => $this->customer->id, 'name' => $this->customer->name, 'phone' => $this->customer->phone]
                : null,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'fulfillment_type' => $this->fulfillment_type->value,
            'fulfillment_label' => $this->fulfillment_type->label(),
            'notes' => $this->notes,
            'coupon_code' => $this->coupon_code,
            'coupon_discount' => $this->coupon ? (float) $this->coupon->discount : null,
            'discount_amount' => (float) $this->discount_amount,
            'total' => (float) $this->total,
            'created_at' => $this->created_at->toIso8601String(),
            'items' => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'type' => $item->type->value,
                'product_id' => $item->product_id,
                'bundle_id' => $item->bundle_id,
                'name' => $item->name,
                'unit_price' => (float) $item->unit_price,
                'sale_price' => $item->sale_price ? (float) $item->sale_price : null,
                'sale_percentage' => $item->sale_percentage ? (float) $item->sale_percentage : null,
                'quantity' => $item->quantity,
                'subtotal' => (float) $item->subtotal,
                'notes' => $item->notes,
                'thumbnail_url' => $item->type->value === 'product'
                    ? ($item->product?->getFirstMediaUrl('cover', 'thumbnail') ?: null)
                    : ($item->bundle?->getFirstMediaUrl('cover', 'thumbnail') ?: null),
                'lines' => $item->lines->map(fn ($line) => [
                    'id' => $line->id,
                    'product_name' => $line->product_name,
                    'quantity' => $line->quantity,
                ]),
            ]),
        ];
    }
}
