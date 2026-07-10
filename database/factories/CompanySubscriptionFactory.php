<?php

namespace Database\Factories;

use App\Models\CompanySubscription;
use App\Models\Plan;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanySubscription>
 */
class CompanySubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plan = Plan::firstOrCreate(
            ['slug' => Plan::STARTER],
            [
                'name' => 'Starter',
                'description' => 'For focused campaign production and reusable assets.',
                'price_monthly' => 2999,
                'currency' => 'INR',
                'max_users' => 3,
                'max_projects' => 25,
                'monthly_ai_credits' => 150,
                'max_storage_mb' => 500,
                'max_generated_assets' => 100,
                'max_video_minutes' => 10,
                'ai_enabled' => true,
                'post_generation_enabled' => true,
                'image_generation_enabled' => true,
                'video_generation_enabled' => true,
                'asset_downloads_enabled' => true,
                'is_active' => true,
                'is_custom' => false,
            ],
        );

        return [
            'workspace_id' => Workspace::factory(),
            'plan_id' => $plan->id,
            'plan_name_snapshot' => $plan->name,
            'price_snapshot' => $plan->price_monthly,
            'status' => CompanySubscription::STATUS_ACTIVE,
            'billing_cycle' => 'monthly',
            'country_code' => 'IN',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'billing_country_code' => 'IN',
            'provider' => CompanySubscription::PROVIDER_MANUAL,
            'starts_at' => now(),
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CompanySubscription::STATUS_EXPIRED,
            'current_period_ends_at' => now()->subDay(),
        ]);
    }

    public function stripe(): static
    {
        return $this->state(fn (array $attributes): array => [
            'provider' => CompanySubscription::PROVIDER_STRIPE,
            'stripe_customer_id' => 'cus_test_'.fake()->uuid(),
            'stripe_subscription_id' => 'sub_test_'.fake()->uuid(),
            'stripe_price_id' => 'price_test_'.fake()->uuid(),
        ]);
    }
}
