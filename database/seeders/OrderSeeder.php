<?php

namespace Database\Seeders;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        [$maria, $carlos] = User::role('customer')->orderBy('id')->take(2)->get();

        Order::create([
            'customer_id' => $maria->id,
            'customer_name' => $maria->name,
            'customer_phone' => $maria->phone,
            'customer_email' => $maria->email,
            'status' => OrderStatus::Pending,
            'fulfillment_type' => FulfillmentType::DineIn,
            'order_type' => OrderType::Food,
            'notes' => 'Sin cebolla por favor',
            'total' => 90.00,
            'scheduled_at' => null,
        ]);

        Order::create([
            'customer_id' => $carlos->id,
            'customer_name' => $carlos->name,
            'customer_phone' => $carlos->phone,
            'customer_email' => $carlos->email,
            'status' => OrderStatus::Delivered,
            'fulfillment_type' => FulfillmentType::Pickup,
            'order_type' => OrderType::Food,
            'notes' => null,
            'total' => 53.00,
            'scheduled_at' => null,
        ]);
    }
}
