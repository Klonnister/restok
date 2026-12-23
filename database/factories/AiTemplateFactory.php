<?php

namespace Database\Factories;

use App\Models\AiModel;
use App\Models\AiTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiTemplate>
 */
class AiTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'ai_model_id' => AiModel::factory(),
            'name' => fake()->sentence(3),
            'params' => ['max_completion_tokens' => 2000, 'reasoning_effort' => 'medium'],
            'prompt' => fake()->paragraph(),
        ];
    }
}
