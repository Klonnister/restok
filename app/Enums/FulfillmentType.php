<?php

namespace App\Enums;

enum FulfillmentType: string
{
    case Pickup = 'pickup';
    case DineIn = 'dine_in';
    case Delivery = 'delivery';

    public function label(): string
    {
        return match ($this) {
            self::Pickup => 'Recoger en tienda',
            self::DineIn => 'Consumir en tienda',
            self::Delivery => 'A domicilio',
        };
    }
}
