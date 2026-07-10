<?php

namespace Database\Factories;

use App\Models\Channel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Channel>
 */
class ChannelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'LinkedIn',
            'Instagram',
            'Facebook',
            'X',
            'TikTok',
            'YouTube Shorts',
            'Pinterest',
            'Threads',
        ]).fake()->unique()->numberBetween(1, 999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'color' => '#111111',
            'character_limit' => fake()->numberBetween(220, 3000),
            'caption_limit' => fake()->numberBetween(150, 2200),
            'recommended_hashtags' => ['#brand', '#campaign'],
            'recommended_image_count' => fake()->numberBetween(1, 5),
            'recommended_video_duration_seconds' => fake()->numberBetween(15, 60),
            'recommended_tone' => 'Professional',
            'aspect_ratio' => fake()->randomElement(['1:1', '4:5', '9:16', '16:9']),
            'description_limit' => fake()->numberBetween(150, 5000),
            'display_order' => fake()->numberBetween(1, 50),
            'status' => Channel::STATUS_ACTIVE,
        ];
    }
}
