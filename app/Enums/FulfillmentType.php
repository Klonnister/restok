<?php

namespace App\Enums;

enum FulfillmentType: string
{
    case DineIn = 'dine_in';
    case Takeout = 'takeout';

    public function label(): string
    {
        return match ($this) {
            self::DineIn => 'Para comer aquí',
            self::Takeout => 'Para llevar',
        };
    }
}
