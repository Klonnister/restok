<?php

namespace App\Enums;

enum ProductType: string
{
    case Dish = 'dish';
    case Addon = 'addon';
    case Combo = 'combo';

    public function label(): string
    {
        return match ($this) {
            self::Dish => 'Platillo',
            self::Addon => 'Adicional',
            self::Combo => 'Combo',
        };
    }
}
