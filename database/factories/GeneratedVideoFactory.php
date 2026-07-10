<?php

namespace Database\Factories;

use App\Enums\GeneratedVideoStatus;
use App\Models\GeneratedVideo;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GeneratedVideo>
 */
class GeneratedVideoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'title' => fake()->sentence(4),
            'aspect_ratio' => '9:16',
            'duration_seconds' => 15,
            'caption_style' => 'Clean text overlays',
            'include_captions' => true,
            'include_music' => false,
            'include_voiceover' => false,
            'video_path' => null,
            'video_url' => null,
            'status' => GeneratedVideoStatus::Draft,
            'error_message' => null,
            'metadata' => [],
        ];
    }
}
