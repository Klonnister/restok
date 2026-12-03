<?php

namespace Database\Factories;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'status' => OrderStatus::Pending,
            'fulfillment_type' => $this->faker->randomElement(FulfillmentType::cases()),
            'order_type' => OrderType::Food,
            'notes' => $this->faker->optional()->sentence(),
            'total' => 0,
            'scheduled_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => OrderStatus::Pending]);
    }

    public function preparing(): static
    {
        return $this->state(fn (array $attributes) => ['status' => OrderStatus::Preparing]);
    }

    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => ['status' => OrderStatus::Delivered]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => OrderStatus::Cancelled]);
    }
}
