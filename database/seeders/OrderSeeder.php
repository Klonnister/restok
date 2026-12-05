<?php

namespace Database\Seeders;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        [$maria, $carlos, $ana] = Customer::orderBy('id')->take(3)->get();

        Order::create([
            'customer_id' => $maria->id,
            'status' => OrderStatus::Pending,
            'fulfillment_type' => FulfillmentType::DineIn,
            'order_type' => OrderType::Food,
            'notes' => 'Sin cebolla por favor',
            'total' => 90.00,
            'scheduled_at' => null,
        ]);

        Order::create([
            'customer_id' => $carlos->id,
            'status' => OrderStatus::Delivered,
            'fulfillment_type' => FulfillmentType::Takeout,
            'order_type' => OrderType::Food,
            'notes' => null,
            'total' => 55.00,
            'scheduled_at' => null,
        ]);

        Order::create([
            'customer_id' => $ana->id,
            'status' => OrderStatus::Pending,
            'fulfillment_type' => FulfillmentType::Takeout,
            'order_type' => OrderType::Retail,
            'notes' => null,
            'total' => 63.00,
            'scheduled_at' => null,
        ]);
    }
}
