<?php

namespace App\Enums;

enum OrderItemType: string
{
    case Product = 'product';
    case Bundle  = 'bundle';
}
