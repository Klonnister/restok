<?php

namespace App\Models;

use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    protected $fillable = [
        'day_of_week',
        'opens_at',
        'closes_at',
        'is_closed',
    ];

    protected function casts(): array
    {
        return [
            'is_closed' => 'boolean',
        ];
    }

    public function scopeForToday(Builder $query): Builder
    {
        return $query->where('day_of_week', now()->dayOfWeek);
    }

    public function isOpenNow(): bool
    {
        if ($this->is_closed || ! $this->opens_at || ! $this->closes_at) {
            return false;
        }

        $now = now()->format('H:i:s');

        return $now >= $this->opens_at && $now <= $this->closes_at;
    }
}
