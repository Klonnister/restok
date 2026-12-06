<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Seeder;

class OrderItemSeeder extends Seeder
{
    public function run(): void
    {
        [$order1, $order2] = Order::orderBy('id')->take(2)->get();

        $pollo    = Product::where('name', 'Pollo asado')->first();
        $caldo    = Product::where('name', 'Caldo de res')->first();
        $limonada = Product::where('name', 'Limonada natural')->first();

        // Orden 1: pollo x2
        OrderItem::create([
            'order_id'   => $order1->id,
            'type'       => 'product',
            'product_id' => $pollo->id,
            'name'       => $pollo->name,
            'unit_price' => $pollo->price,
            'quantity'   => 2,
            'subtotal'   => $pollo->price * 2,
        ]);

        // Orden 2: caldo x1 + limonada x1
        OrderItem::create([
            'order_id'   => $order2->id,
            'type'       => 'product',
            'product_id' => $caldo->id,
            'name'       => $caldo->name,
            'unit_price' => $caldo->price,
            'quantity'   => 1,
            'subtotal'   => $caldo->price,
        ]);

        OrderItem::create([
            'order_id'   => $order2->id,
            'type'       => 'product',
            'product_id' => $limonada->id,
            'name'       => $limonada->name,
            'unit_price' => $limonada->price,
            'quantity'   => 1,
            'subtotal'   => $limonada->price,
        ]);
    }
}
