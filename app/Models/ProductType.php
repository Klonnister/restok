<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductType extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'icon', 'accepts_orders', 'accepts_brand', 'accepts_category', 'accepts_dine_in', 'name'];

    protected function casts(): array
    {
        return [
            'accepts_orders' => 'boolean',
            'accepts_brand' => 'boolean',
            'accepts_category' => 'boolean',
            'accepts_dine_in' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
