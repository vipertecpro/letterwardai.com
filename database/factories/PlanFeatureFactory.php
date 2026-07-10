<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanFeature>
 */
class PlanFeatureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'label' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'is_highlighted' => fake()->boolean(20),
            'is_available' => true,
            'display_order' => fake()->numberBetween(0, 20),
        ];
    }
}
