<?php

namespace App\Models;

use Database\Factories\AiTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiTemplate extends Model
{
    /** @use HasFactory<AiTemplateFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'ai_model_id',
        'name',
        'params',
        'prompt',
    ];

    protected function casts(): array
    {
        return [
            'params' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class);
    }
}
