<?php

namespace App\Models;

use Database\Factories\AiErrorLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiErrorLog extends Model
{
    /** @use HasFactory<AiErrorLogFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'ai_model_id',
        'provider',
        'model_identifier',
        'type',
        'request_payload',
        'error_code',
        'error_message',
        'error_body',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'error_body' => 'array',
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
