<?php

namespace Database\Factories;

use App\Enums\OrderType;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => $this->faker->unique()->words(3, true),
            'description' => $this->faker->optional()->sentence(),
            'price' => $this->faker->randomFloat(2, 15, 150),
            'type' => ProductType::Dish,
            'order_type' => OrderType::Food,
            'is_available' => true,
            'sort_order' => $this->faker->numberBetween(0, 20),
        ];
    }

    public function addon(): static
    {
        return $this->state(fn (array $attributes) => ['type' => ProductType::Addon]);
    }

    public function combo(): static
    {
        return $this->state(fn (array $attributes) => ['type' => ProductType::Combo]);
    }

    public function retail(): static
    {
        return $this->state(fn (array $attributes) => ['order_type' => OrderType::Retail]);
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => ['is_available' => false]);
    }
}
