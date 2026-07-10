<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function (Post $post): void {
            $project = $post->project()->first();

            if (! $project instanceof Project) {
                return;
            }

            $workspace = $project->workspace()->first();

            if ($workspace !== null && ! $workspace->users()->whereKey($post->user_id)->exists()) {
                $workspace->users()->attach($post->user_id, ['role' => User::ROLE_TEAM_MEMBER]);
            }
        });
    }

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'user_id' => User::factory(),
            'title' => fake()->sentence(5),
            'body' => fake()->paragraphs(2, true),
            'improved_title' => null,
            'improved_body' => null,
            'target_platform' => 'LinkedIn',
            'tone' => 'Professional',
            'content_type' => 'Short post',
            'call_to_action' => null,
            'global_style' => 'Clean corporate',
            'hashtags' => [],
            'status' => PostStatus::Draft,
        ];
    }
}
