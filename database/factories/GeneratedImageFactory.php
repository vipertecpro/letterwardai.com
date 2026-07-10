<?php

namespace Database\Factories;

use App\Enums\GeneratedImageStatus;
use App\Models\GeneratedImage;
use App\Models\Post;
use App\Models\PostScene;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GeneratedImage>
 */
class GeneratedImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'post_scene_id' => PostScene::factory(),
            'prompt' => fake()->sentence(12),
            'image_path' => null,
            'image_url' => null,
            'is_selected' => false,
            'status' => GeneratedImageStatus::Pending,
            'error_message' => null,
            'metadata' => [],
        ];
    }
}
