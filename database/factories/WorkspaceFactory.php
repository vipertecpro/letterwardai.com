<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' Content Studio';

        return [
            'owner_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name.' '.fake()->unique()->numberBetween(1000, 9999)),
            'company_email' => fake()->companyEmail(),
            'company_phone' => fake()->phoneNumber(),
            'company_website' => fake()->url(),
            'status' => 'active',
            'plan_name' => 'Starter',
            'max_users' => 5,
            'max_projects' => 25,
            'monthly_ai_credits' => 150,
            'max_storage_mb' => 1024,
            'max_generated_assets' => 100,
            'max_video_minutes' => 10,
            'ai_enabled' => true,
            'company_profile_completed_at' => now(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
