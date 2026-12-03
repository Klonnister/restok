<?php

namespace App\Enums;

enum OrderType: string
{
    case Food = 'food';
    case Retail = 'retail';

    public function label(): string
    {
        return match ($this) {
            self::Food => 'Comida',
            self::Retail => 'Productos',
        };
    }
}
