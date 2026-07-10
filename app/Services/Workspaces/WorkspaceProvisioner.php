<?php

namespace App\Services\Workspaces;

use App\Models\CompanySubscription;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkspaceProvisioner
{
    public function ensureFor(User $user): Workspace
    {
        $workspace = $user->workspaces()->oldest('workspaces.id')->first();

        if ($workspace instanceof Workspace) {
            $this->ensureFreeTrialSubscription($workspace);

            return $workspace->refresh();
        }

        return DB::transaction(function () use ($user): Workspace {
            $workspace = Workspace::create([
                'owner_id' => $user->id,
                'name' => "{$user->name}'s Letterward AI Workspace",
                'slug' => $this->uniqueSlug($user->name.' letterward ai', $user),
            ]);

            $user->forceFill([
                'role' => $user->isSuperAdmin() ? User::ROLE_SUPER_ADMIN : User::ROLE_COMPANY_ADMIN,
                'status' => User::STATUS_ACTIVE,
            ])->save();

            $workspace->users()->attach($user->id, ['role' => 'owner']);
            $this->ensureFreeTrialSubscription($workspace);

            return $workspace;
        });
    }

    public function createFor(User $user, string $companyName, ?string $website = null): Workspace
    {
        return DB::transaction(function () use ($user, $companyName, $website): Workspace {
            $workspace = Workspace::create([
                'owner_id' => $user->id,
                'name' => $companyName,
                'slug' => $this->uniqueSlug($companyName, $user),
                'company_website' => $website,
                'company_profile_completed_at' => now(),
            ]);

            $user->forceFill([
                'role' => $user->isSuperAdmin() ? User::ROLE_SUPER_ADMIN : User::ROLE_COMPANY_ADMIN,
                'status' => User::STATUS_ACTIVE,
            ])->save();

            $workspace->users()->attach($user->id, ['role' => 'owner']);
            $this->ensureFreeTrialSubscription($workspace);

            return $workspace;
        });
    }

    private function ensureFreeTrialSubscription(Workspace $workspace): void
    {
        if ($workspace->subscriptions()->exists()) {
            return;
        }

        $plan = Plan::firstOrCreate(
            ['slug' => Plan::FREE_TRIAL],
            [
                'name' => 'Free Trial',
                'description' => 'Try the content studio with a focused campaign workspace.',
                'trial_days' => 7,
                'price_monthly' => 0,
                'currency' => 'INR',
                'max_users' => 1,
                'max_projects' => 1,
                'monthly_ai_credits' => 10,
                'max_storage_mb' => 250,
                'max_generated_assets' => 10,
                'max_video_minutes' => 1,
                'ai_enabled' => true,
                'post_generation_enabled' => true,
                'image_generation_enabled' => true,
                'video_generation_enabled' => true,
                'asset_downloads_enabled' => true,
                'is_active' => true,
                'is_custom' => false,
            ],
        );

        CompanySubscription::firstOrCreate(
            ['workspace_id' => $workspace->id, 'provider' => CompanySubscription::PROVIDER_MANUAL],
            [
                'plan_id' => $plan->id,
                'plan_name_snapshot' => $plan->name,
                'status' => CompanySubscription::STATUS_TRIALING,
                'billing_cycle' => 'monthly',
                'starts_at' => now(),
                'trial_ends_at' => now()->addDays($plan->trial_days ?? 7),
                'current_period_starts_at' => now(),
                'current_period_ends_at' => now()->addMonth(),
                'notes' => 'Free trial created during workspace provisioning.',
            ],
        );

        $workspace->forceFill([
            'plan_name' => $plan->name,
            'max_users' => $plan->max_users,
            'max_projects' => $plan->max_projects,
            'monthly_ai_credits' => $plan->monthly_ai_credits,
            'max_storage_mb' => $plan->max_storage_mb,
            'max_generated_assets' => $plan->max_generated_assets,
            'max_video_minutes' => $plan->max_video_minutes,
            'ai_enabled' => $plan->ai_enabled,
        ])->save();
    }

    private function uniqueSlug(string $companyName, User $user): string
    {
        return Str::slug($companyName.' letterward ai '.$user->id);
    }
}
