<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function (Project $project): void {
            $workspace = $project->workspace()->first();

            if ($workspace instanceof Workspace && ! $workspace->users()->whereKey($project->user_id)->exists()) {
                $workspace->users()->attach($project->user_id, ['role' => User::ROLE_TEAM_MEMBER]);
            }
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'user_id' => User::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(12),
            'target_platform' => fake()->randomElement(['LinkedIn', 'Instagram', 'X', 'Facebook', 'TikTok']),
            'tone' => fake()->randomElement(['Professional', 'Friendly', 'Direct', 'Premium']),
            'status' => Project::STATUS_DRAFT,
            'current_step' => Project::STEP_PROJECT,
        ];
    }
}
