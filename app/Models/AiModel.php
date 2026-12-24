<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiModel extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'provider',
        'model_id',
        'name',
        'type',
        'is_active',
        'is_default',
        'config',
        'input_token_price',
        'output_token_price',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'config' => 'array',
            'input_token_price' => 'decimal:8',
            'output_token_price' => 'decimal:8',
        ];
    }

    public function scopeActive($query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOfType($query, string $type): void
    {
        $query->where('type', $type);
    }

    public function scopeForProvider($query, string $provider): void
    {
        $query->where('provider', $provider);
    }
}
