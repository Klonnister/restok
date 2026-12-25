<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = $this->faker->randomElement(['percentage', 'amount']);

        return [
            'code' => strtoupper($this->faker->unique()->bothify('????##')),
            'discount_type' => $type,
            'discount' => $type === 'percentage'
                ? $this->faker->numberBetween(5, 50)
                : $this->faker->numberBetween(10, 100),
            'is_active' => true,
            'max_uses' => $this->faker->randomElement([1, 5, 10, null]),
            'uses_count' => 0,
        ];
    }

    public function percentage(): static
    {
        return $this->state(['discount_type' => 'percentage']);
    }

    public function amount(): static
    {
        return $this->state(['discount_type' => 'amount']);
    }

    public function unlimited(): static
    {
        return $this->state(['max_uses' => null]);
    }
}
