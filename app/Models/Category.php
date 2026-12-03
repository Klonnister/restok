<?php

namespace App\Models;

use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'order_type',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'order_type' => OrderType::class,
            'is_active' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    public function scopeForFood(Builder $query): Builder
    {
        return $query->where('order_type', OrderType::Food);
    }

    public function scopeForRetail(Builder $query): Builder
    {
        return $query->where('order_type', OrderType::Retail);
    }
}
