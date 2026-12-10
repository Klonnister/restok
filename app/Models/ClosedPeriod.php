<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClosedPeriod extends Model
{
    protected $fillable = [
        'date',
        'starts_at',
        'ends_at',
        'reason',
        'repeats_yearly',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'repeats_yearly' => 'boolean',
        ];
    }

    public function isFullDay(): bool
    {
        return is_null($this->starts_at) && is_null($this->ends_at);
    }
}
