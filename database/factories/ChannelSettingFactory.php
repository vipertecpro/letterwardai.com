<?php

namespace Database\Factories;

use App\Models\Channel;
use App\Models\ChannelSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelSetting>
 */
class ChannelSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel_id' => Channel::factory(),
            'key' => fake()->unique()->slug(2),
            'value' => ['value' => fake()->word()],
            'value_type' => 'string',
            'is_public' => true,
            'display_order' => fake()->numberBetween(1, 20),
            'description' => fake()->sentence(),
        ];
    }
}
