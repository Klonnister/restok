<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->getFirstMediaUrl('avatar', 'cover') ?: null,
            'thumbnail_url' => $this->getFirstMediaUrl('avatar', 'thumbnail') ?: null,
            'role' => $this->roles->first()?->name,
            'role_alias' => $this->roles->first()?->alias ?? $this->roles->first()?->name,
            'status' => $this->status,
            'notes' => $this->notes,
            'receives_order_notifications' => (bool) $this->receives_order_notifications,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
