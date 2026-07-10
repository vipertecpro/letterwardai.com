<?php

namespace Database\Factories;

use App\Models\Channel;
use App\Models\Project;
use App\Models\ProjectChannel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectChannel>
 */
class ProjectChannelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'channel_id' => Channel::factory(),
            'status' => ProjectChannel::STATUS_ACTIVE,
            'settings_snapshot' => [
                'character_limit' => 3000,
                'recommended_hashtags' => ['#brand'],
            ],
        ];
    }
}
