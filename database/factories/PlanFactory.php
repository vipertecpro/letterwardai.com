<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' Plan';

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'short_description' => fake()->sentence(6),
            'description' => fake()->sentence(),
            'badge_label' => null,
            'display_order' => fake()->numberBetween(1, 20),
            'trial_days' => null,
            'price_monthly' => fake()->numberBetween(1000, 9999),
            'price_yearly' => null,
            'currency' => 'INR',
            'max_users' => fake()->numberBetween(3, 20),
            'max_projects' => fake()->numberBetween(10, 500),
            'monthly_ai_credits' => fake()->numberBetween(100, 10000),
            'max_storage_mb' => fake()->numberBetween(500, 5000),
            'max_generated_assets' => fake()->numberBetween(25, 1000),
            'max_video_minutes' => fake()->numberBetween(5, 120),
            'ai_enabled' => true,
            'post_generation_enabled' => true,
            'image_generation_enabled' => true,
            'video_generation_enabled' => true,
            'asset_downloads_enabled' => true,
            'is_active' => true,
            'is_public' => true,
            'is_featured' => false,
            'is_custom' => false,
            'billing_type' => Plan::BILLING_TYPE_SUBSCRIPTION,
        ];
    }

    public function starter(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Starter',
            'slug' => Plan::STARTER,
            'price_monthly' => 999,
            'max_users' => 2,
            'max_projects' => 25,
            'monthly_ai_credits' => 150,
            'max_storage_mb' => 500,
            'max_generated_assets' => 100,
            'max_video_minutes' => 10,
        ]);
    }

    public function freeTrial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Free Trial',
            'slug' => Plan::FREE_TRIAL,
            'trial_days' => 7,
            'price_monthly' => 0,
            'max_users' => 1,
            'max_projects' => 1,
            'monthly_ai_credits' => 10,
            'max_storage_mb' => 250,
            'max_generated_assets' => 10,
            'max_video_minutes' => 1,
        ]);
    }

    public function business(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Business',
            'slug' => Plan::BUSINESS,
            'price_monthly' => 9999,
            'max_users' => 15,
            'max_projects' => 500,
            'monthly_ai_credits' => 3000,
            'max_storage_mb' => 5000,
            'max_generated_assets' => 2000,
            'max_video_minutes' => 120,
            'is_featured' => true,
            'priority_queue_enabled' => true,
            'priority_support_enabled' => true,
            'multi_platform_publishing_enabled' => false,
            'team_collaboration_enabled' => false,
        ]);
    }
}
