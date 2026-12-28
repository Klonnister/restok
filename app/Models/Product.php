<?php

namespace App\Models;

use App\Casts\VectorCast;
use App\Support\MediaLibrary\ProductPathGenerator;
use App\Traits\HasEmbedding;
use App\Traits\HasSlug;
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
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

class Product extends Model implements HasMedia
{
    use HasEmbedding, HasFactory, HasSlug, InteractsWithMedia, SoftDeletes;

    protected static function booting(): void
    {
        PathGeneratorFactory::setCustomPathGenerators(static::class, ProductPathGenerator::class);
    }

    protected $fillable = [
        'category_id',
        'product_type_id',
        'brand_id',
        'name',
        'slug',
        'description',
        'price',
        'sale_price',
        'sale_percentage',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'sale_percentage' => 'decimal:2',
            'is_available' => 'boolean',
            'embedding' => VectorCast::class,
        ];
    }

    public function embeddableText(): string
    {
        return trim($this->name.' '.($this->description ?? ''));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class, 'bundle_products');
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
        return $query->orderBy('name');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
        $this->addMediaCollection('description_images');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumbnail')
            ->width(400)
            ->height(300)
            ->optimize();

        $this->addMediaConversion('cover')
            ->width(900)
            ->optimize();

        $this->addMediaConversion('web')
            ->width(800)
            ->height(800)
            ->optimize()
            ->nonQueued()
            ->performOnCollections('description_images');
    }
}
