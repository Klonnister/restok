<?php

namespace App\Models;

use App\Casts\VectorCast;
use App\Traits\HasEmbedding;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Bundle extends Model
{
    use HasEmbedding, HasFactory;

    protected $fillable = ['name', 'price', 'sale_price', 'sale_percentage', 'is_active', 'disabled_at'];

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
        return $this->name;
    }

    protected function embeddableFields(): array
    {
        return ['name'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'bundle_products')
            ->withPivot('quantity')
            ->withTimestamps();
    }
}
