<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\UpgradeRequest;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UpgradeRequest>
 */
class UpgradeRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'requested_by' => User::factory()->companyAdmin(),
            'current_plan_id' => null,
            'requested_plan_id' => Plan::factory()->business(),
            'requested_plan_name' => 'Business',
            'message' => fake()->sentence(),
            'status' => UpgradeRequest::STATUS_NEW,
        ];
    }
}
