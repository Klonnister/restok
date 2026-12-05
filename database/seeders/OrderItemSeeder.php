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
        [$order1, $order2, $order3] = Order::orderBy('id')->take(3)->get();

        $pollo = Product::where('name', 'Pollo asado')->first();
        $limonada = Product::where('name', 'Limonada natural')->first();
        $comboAlmuerzo = Product::where('name', 'Combo almuerzo')->first();
        $escoba = Product::where('name', 'Escoba')->first();
        $trapeador = Product::where('name', 'Trapeador')->first();

        // Orden 1: pollo x2 + limonada x2
        OrderItem::create([
            'order_id' => $order1->id,
            'product_id' => $pollo->id,
            'product_name' => $pollo->name,
            'product_price' => $pollo->price,
            'quantity' => 2,
            'notes' => null,
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'product_id' => $limonada->id,
            'product_name' => $limonada->name,
            'product_price' => $limonada->price,
            'quantity' => 2,
            'notes' => null,
        ]);

        // Orden 2: combo almuerzo x1
        OrderItem::create([
            'order_id' => $order2->id,
            'product_id' => $comboAlmuerzo->id,
            'product_name' => $comboAlmuerzo->name,
            'product_price' => $comboAlmuerzo->price,
            'quantity' => 1,
            'notes' => null,
        ]);

        // Orden 3: escoba x1 + trapeador x1
        OrderItem::create([
            'order_id' => $order3->id,
            'product_id' => $escoba->id,
            'product_name' => $escoba->name,
            'product_price' => $escoba->price,
            'quantity' => 1,
            'notes' => null,
        ]);

        OrderItem::create([
            'order_id' => $order3->id,
            'product_id' => $trapeador->id,
            'product_name' => $trapeador->name,
            'product_price' => $trapeador->price,
            'quantity' => 1,
            'notes' => null,
        ]);
    }
}
