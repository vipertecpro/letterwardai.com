<?php

namespace App\Services\Billing;

use App\Models\CompanySubscription;
use App\Models\Plan;
use App\Models\Workspace;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function currentSubscription(Workspace $workspace): ?CompanySubscription
    {
        return $workspace->subscriptions()
            ->with('plan')
            ->latest('id')
            ->first();
    }

    public function activeSubscription(Workspace $workspace): ?CompanySubscription
    {
        return $workspace->subscriptions()
            ->with('plan')
            ->whereIn('status', [CompanySubscription::STATUS_ACTIVE, CompanySubscription::STATUS_TRIALING])
            ->latest('id')
            ->first();
    }

    public function hasActiveSubscription(Workspace $workspace): bool
    {
        return $this->activeSubscription($workspace) instanceof CompanySubscription;
    }

    public function assertPaidUsageAllowed(Workspace $workspace, string $field = 'billing'): void
    {
        if (! $workspace->isActive()) {
            throw ValidationException::withMessages([
                $field => 'Your company workspace is inactive. Please contact support.',
            ]);
        }

        $subscription = $this->activeSubscription($workspace);

        if (! $subscription instanceof CompanySubscription) {
            throw ValidationException::withMessages([
                $field => 'Your subscription is not active. Please update your billing to continue using Letterward AI.',
            ]);
        }

        $trialEndsAt = $subscription->trial_ends_at !== null
            ? Carbon::parse($subscription->trial_ends_at)
            : null;

        if ($subscription->status === CompanySubscription::STATUS_TRIALING && $trialEndsAt?->isPast() === true) {
            throw ValidationException::withMessages([
                $field => 'Your trial has ended. Please subscribe or contact Letterward AI to continue using this workspace.',
            ]);
        }
    }

    public function applyPlanToWorkspace(Workspace $workspace, Plan $plan): Workspace
    {
        $workspace->forceFill([
            'plan_name' => $plan->name,
            'max_users' => $plan->max_users ?? $workspace->max_users,
            'max_projects' => $plan->max_projects ?? $workspace->max_projects,
            'monthly_ai_credits' => $plan->monthly_ai_credits ?? $workspace->monthly_ai_credits,
            'max_storage_mb' => $plan->max_storage_mb ?? $workspace->max_storage_mb,
            'max_generated_assets' => $plan->max_generated_assets ?? $workspace->max_generated_assets,
            'max_video_minutes' => $plan->max_video_minutes ?? $workspace->max_video_minutes,
            'ai_enabled' => $plan->ai_enabled && $plan->post_generation_enabled,
        ])->save();

        return $workspace;
    }
}
