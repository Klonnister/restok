<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClosedPeriodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->format('Y-m-d'),
            'starts_at' => $this->starts_at ? substr($this->starts_at, 0, 5) : null,
            'ends_at' => $this->ends_at ? substr($this->ends_at, 0, 5) : null,
            'reason' => $this->reason,
            'repeats_yearly' => $this->repeats_yearly,
        ];
    }
}
