<?php

namespace App\Models;

use App\Enums\OrderType;
use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'type',
        'order_type',
        'is_available',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'type' => ProductType::class,
            'order_type' => OrderType::class,
            'is_available' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function components(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'combo_items', 'combo_id', 'product_id');
    }

    public function combos(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'combo_items', 'product_id', 'combo_id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    public function scopeDishes(Builder $query): Builder
    {
        return $query->where('type', ProductType::Dish);
    }

    public function scopeAddons(Builder $query): Builder
    {
        return $query->where('type', ProductType::Addon);
    }

    public function scopeCombos(Builder $query): Builder
    {
        return $query->where('type', ProductType::Combo);
    }

    public function scopeForFood(Builder $query): Builder
    {
        return $query->where('order_type', OrderType::Food);
    }

    public function scopeForRetail(Builder $query): Builder
    {
        return $query->where('order_type', OrderType::Retail);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumbnail')
            ->width(400)
            ->height(300)
            ->optimize();
    }
}
