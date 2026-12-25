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
            'customer' => $this->customer_id ? [
                'id' => $this->customer_id,
                'name' => $this->customer_name,
                'phone' => $this->customer_phone,
                'email' => $this->customer_email,
            ] : null,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'fulfillment_type' => $this->fulfillment_type->value,
            'fulfillment_label' => $this->fulfillment_type->label(),
            'notes' => $this->notes,
            'coupon_code' => $this->coupon_code,
            'coupon_discount' => $this->coupon ? (float) $this->coupon->discount : null,
            'coupon_discount_type' => $this->coupon?->discount_type,
            'discount_amount' => (float) $this->discount_amount,
            'total' => (float) $this->total,
            'is_resolved' => $this->isResolved(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'can_update_status' => $this->canUpdateStatus(),
            'payment_status' => $this->payment_status,
            'payment_status_label' => $this->payment_status === 'paid' ? 'Pagado' : 'Pendiente de pago',
            'payment_method' => $this->payment_method,
            'payment_method_label' => match ($this->payment_method) {
                'cash' => 'Efectivo',
                'transfer' => 'Transferencia',
                'deposit' => 'Depósito',
                'credit' => 'Al crédito',
                default => null,
            },
            'paid_at' => $this->paid_at?->toIso8601String(),
            'can_update_payment_status' => $this->canUpdatePaymentStatus(),
            'can_update_payment_method' => $this->canUpdatePaymentMethod(),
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
