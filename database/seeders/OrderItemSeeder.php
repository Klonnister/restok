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

        $pollo = Product::where('name', 'Pollo asado')->first();
        $caldo = Product::where('name', 'Caldo de res')->first();
        $limonada = Product::where('name', 'Limonada natural')->first();

        // Orden 1: pollo x2 → 90.00
        OrderItem::create([
            'order_id' => $order1->id,
            'product_id' => $pollo->id,
            'product_name' => $pollo->name,
            'product_price' => $pollo->price,
            'quantity' => 2,
            'notes' => null,
        ]);

        // Orden 2: caldo x1 + limonada x1 → 53.00
        OrderItem::create([
            'order_id' => $order2->id,
            'product_id' => $caldo->id,
            'product_name' => $caldo->name,
            'product_price' => $caldo->price,
            'quantity' => 1,
            'notes' => null,
        ]);

        OrderItem::create([
            'order_id' => $order2->id,
            'product_id' => $limonada->id,
            'product_name' => $limonada->name,
            'product_price' => $limonada->price,
            'quantity' => 1,
            'notes' => null,
        ]);
    }
}
