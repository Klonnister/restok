<?php

namespace Database\Factories;

use App\Models\AiErrorLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiErrorLog>
 */
class AiErrorLogFactory extends Factory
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
            'ai_model_id' => null,
            'provider' => 'openai',
            'model_identifier' => fake()->randomElement(['gpt-6.1-terra', 'gpt-6.2-sol', 'gpt-6-luna']),
            'type' => 'text',
            'request_payload' => [
                'prompt' => fake()->sentence(),
                'params' => ['temperature' => 0.7, 'max_tokens' => 1000],
            ],
            'error_code' => fake()->randomElement(['invalid_api_key', 'rate_limit_exceeded', null]),
            'error_message' => fake()->sentence(),
            'error_body' => null,
        ];
    }
}
