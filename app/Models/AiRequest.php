<?php

namespace App\Models;

use Database\Factories\AiRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiRequest extends Model
{
    /** @use HasFactory<AiRequestFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ai_model_id',
        'user_id',
        'type',
        'prompt',
        'response',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'cost_usd',
        'duration_ms',
        'status',
        'error_message',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_tokens' => 'integer',
            'cost_usd' => 'decimal:8',
            'duration_ms' => 'integer',
            'meta' => 'array',
        ];
    }

    public function getCostGtqAttribute(): float
    {
        return round((float) $this->cost_usd * 7.8, 8);
    }

    public function aiModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
