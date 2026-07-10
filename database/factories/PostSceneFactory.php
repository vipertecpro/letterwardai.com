<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\PostScene;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostScene>
 */
class PostSceneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'scene_order' => 1,
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'image_prompt' => fake()->sentence(12),
            'on_screen_text' => fake()->sentence(3),
            'caption' => fake()->sentence(),
            'visual_style' => 'Clean corporate',
        ];
    }
}
