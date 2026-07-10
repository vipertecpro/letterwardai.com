<?php

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->country(),
            'iso2' => fake()->unique()->countryCode(),
            'iso3' => null,
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'locale' => 'en_US',
            'is_active' => true,
            'is_default' => false,
            'display_order' => fake()->numberBetween(1, 20),
        ];
    }
}
