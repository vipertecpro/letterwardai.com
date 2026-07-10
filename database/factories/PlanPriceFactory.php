<?php

namespace Database\Factories;

use App\Models\Country;
use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanPrice>
 */
class PlanPriceFactory extends Factory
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
            'country_id' => Country::factory(),
            'region_code' => null,
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'monthly_amount' => 49,
            'yearly_amount' => null,
            'monthly_compare_at_amount' => null,
            'yearly_compare_at_amount' => null,
            'stripe_monthly_price_id' => null,
            'stripe_yearly_price_id' => null,
            'stripe_monthly_price_active' => false,
            'stripe_yearly_price_active' => false,
            'is_active' => true,
            'is_public' => true,
            'metadata' => [],
        ];
    }
}
