<?php

namespace App\Models;

use App\Casts\VectorCast;
use App\Support\MediaLibrary\BundlePathGenerator;
use App\Traits\HasEmbedding;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

class Bundle extends Model implements HasMedia
{
    use HasEmbedding, HasFactory, HasSlug, InteractsWithMedia, SoftDeletes;

    protected static function booting(): void
    {
        PathGeneratorFactory::setCustomPathGenerators(static::class, BundlePathGenerator::class);
    }

    protected $fillable = ['name', 'slug', 'description', 'price', 'sale_price', 'sale_percentage', 'is_active', 'disabled_at'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'sale_percentage' => 'decimal:2',
            'is_active' => 'boolean',
            'disabled_at' => 'datetime',
            'embedding' => VectorCast::class,
        ];
    }

    public function embeddableText(): string
    {
        return trim($this->name.' '.($this->description ?? ''));
    }

    protected function embeddableFields(): array
    {
        return ['name', 'description'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'bundle_products')
            ->withPivot('quantity')
            ->withTimestamps();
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
