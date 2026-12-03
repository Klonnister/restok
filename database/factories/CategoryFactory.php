<?php

namespace Database\Factories;

use App\Enums\OrderType;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->randomElement([
                'Entradas', 'Platos Fuertes', 'Bebidas', 'Postres',
                'Sopas', 'Ensaladas', 'Especiales del día',
            ]),
            'description' => $this->faker->optional()->sentence(),
            'order_type' => OrderType::Food,
            'sort_order' => $this->faker->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    public function retail(): static
    {
        return $this->state(fn (array $attributes) => ['order_type' => OrderType::Retail]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
