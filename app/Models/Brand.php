<?php

namespace App\Models;

use App\Casts\VectorCast;
use App\Support\MediaLibrary\BrandPathGenerator;
use App\Traits\HasEmbedding;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

class Brand extends Model implements HasMedia
{
    use HasEmbedding, HasFactory, HasSlug, InteractsWithMedia, SoftDeletes;

    protected $fillable = ['product_type_id', 'name', 'slug', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'embedding' => VectorCast::class,
        ];
    }

    public function embeddableText(): string
    {
        return $this->name;
    }

    protected function embeddableFields(): array
    {
        return ['name'];
    }

    protected static function booting(): void
    {
        PathGeneratorFactory::setCustomPathGenerators(static::class, BrandPathGenerator::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumbnail')
            ->width(200)
            ->height(200)
            ->optimize();

        $this->addMediaConversion('cover')
            ->width(600)
            ->optimize();
    }
}
