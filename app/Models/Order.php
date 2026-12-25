<?php

namespace App\Models;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'coupon_id',
        'coupon_code',
        'status',
        'fulfillment_type',
        'order_type',
        'notes',
        'total',
        'discount_amount',
        'scheduled_at',
        'resolved_at',
        'resolved_by',
        'payment_status',
        'payment_method',
        'paid_at',
        'paid_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'fulfillment_type' => FulfillmentType::class,
            'order_type' => OrderType::class,
            'total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'scheduled_at' => 'datetime',
            'resolved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Pending);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value]);
    }

    public function isPending(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    public function isCancelled(): bool
    {
        return $this->status === OrderStatus::Cancelled;
    }

    public function isResolved(): bool
    {
        return $this->status === OrderStatus::Delivered || $this->status === OrderStatus::Cancelled;
    }

    public function canUpdateStatus(): bool
    {
        if (! $this->isResolved()) {
            return true;
        }

        return $this->resolved_at?->isToday() ?? false;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function canUpdatePaymentStatus(): bool
    {
        if (! $this->isPaid()) {
            return true;
        }

        return $this->paid_at?->isToday() ?? false;
    }

    public function canUpdatePaymentMethod(): bool
    {
        return ! $this->isPaid();
    }
}
