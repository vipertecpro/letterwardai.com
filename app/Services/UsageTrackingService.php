<?php

namespace App\Services;

use App\Models\CompanyUsageRecord;
use App\Models\GeneratedImage;
use App\Models\GeneratedVideo;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\BillingService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UsageTrackingService
{
    public const STORAGE_USED = 'storage_used';

    public const AI_ANSWER_GENERATED = 'ai_answer_generated';

    public const AI_REQUEST_FAILED = 'ai_request_failed';

    public const FEEDBACK_SUBMITTED = 'feedback_submitted';

    public const AI_CREDITS_USED = 'ai_credits_used';

    public const CREDIT_ACTION_POST_GENERATION = 'post_generation';

    public const CREDIT_ACTION_IMAGE_GENERATION = 'image_generation';

    public const CREDIT_ACTION_VIDEO_GENERATION = 'video_generation';

    public const POST_GENERATION_CREDITS = 1;

    public const IMAGE_GENERATION_CREDITS = 1;

    public const VIDEO_GENERATION_CREDITS = 1;

    public function __construct(private BillingService $billing) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(Workspace $workspace, ?User $user, string $type, int $quantity = 1, array $metadata = []): CompanyUsageRecord
    {
        return CompanyUsageRecord::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user?->id,
            'type' => $type,
            'quantity' => $quantity,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }

    public function assertCanCreateProject(Workspace $workspace): void
    {
        $this->billing->assertPaidUsageAllowed($workspace, 'project');

        if ($workspace->max_projects !== null && $workspace->projects()->count() >= $workspace->max_projects) {
            throw ValidationException::withMessages([
                'project' => 'Your workspace has reached the project limit for the current plan.',
            ]);
        }
    }

    public function assertHasAiCredits(Workspace $workspace, int $credits, string $field = 'credits'): void
    {
        $this->billing->assertPaidUsageAllowed($workspace, $field);

        if (! $workspace->ai_enabled) {
            throw ValidationException::withMessages([
                $field => 'AI generation is disabled for your current plan.',
            ]);
        }

        if ($credits < 1) {
            return;
        }

        $remaining = $this->aiCreditsRemaining($workspace);

        if ($remaining !== null && $remaining < $credits) {
            throw ValidationException::withMessages([
                $field => 'You do not have enough Creative Credits remaining for this action.',
            ]);
        }
    }

    public function recordAiCredits(Workspace $workspace, ?User $user, int $credits, string $action): ?CompanyUsageRecord
    {
        if ($credits < 1) {
            return null;
        }

        return $this->record($workspace, $user, self::AI_CREDITS_USED, $credits, [
            'action' => $action,
        ]);
    }

    public function aiCreditsUsedThisMonth(Workspace $workspace, ?CarbonInterface $now = null): int
    {
        $now ??= now();

        return (int) $workspace->usageRecords()
            ->where('type', self::AI_CREDITS_USED)
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->sum('quantity');
    }

    public function aiCreditsRemaining(Workspace $workspace, ?CarbonInterface $now = null): ?int
    {
        if ($workspace->monthly_ai_credits === null) {
            return null;
        }

        return max(0, $workspace->monthly_ai_credits - $this->aiCreditsUsedThisMonth($workspace, $now));
    }

    /**
     * @return array{plan_name: string, ai_credits_used: int, ai_credits_remaining: int|null, monthly_ai_credits: int|null, storage_used_mb: int, storage_limit_mb: int|null, projects_used: int, max_projects: int|null, next_billing_label: string, next_billing_date: string|null}
     */
    public function studioSummary(Workspace $workspace): array
    {
        $subscription = $this->billing->activeSubscription($workspace);
        $nextDate = $subscription?->status === 'trialing'
            ? $subscription->trial_ends_at
            : $subscription?->current_period_ends_at;

        return [
            'plan_name' => $subscription?->status === 'trialing'
                ? 'Free Trial'
                : ($subscription?->plan_name_snapshot ?: $workspace->plan_name),
            'ai_credits_used' => $this->aiCreditsUsedThisMonth($workspace),
            'ai_credits_remaining' => $this->aiCreditsRemaining($workspace),
            'monthly_ai_credits' => $workspace->monthly_ai_credits,
            'storage_used_mb' => $this->storageUsedMb($workspace),
            'storage_limit_mb' => $workspace->max_storage_mb,
            'projects_used' => $workspace->projects()->count(),
            'max_projects' => $workspace->max_projects,
            'next_billing_label' => $subscription?->status === 'trialing'
                ? 'Trial ends'
                : 'Renews',
            'next_billing_date' => $nextDate !== null
                ? Carbon::parse($nextDate)->toDateString()
                : null,
        ];
    }

    /**
     * @return array{ai_credits_used: int, ai_credits_remaining: int|null, monthly_ai_credits: int|null, projects_used: int, project_limit: int|null, storage_used_mb: int, storage_limit_mb: int|null}
     */
    public function companySummary(Workspace $workspace): array
    {
        return [
            'ai_credits_used' => $this->aiCreditsUsedThisMonth($workspace),
            'ai_credits_remaining' => $this->aiCreditsRemaining($workspace),
            'monthly_ai_credits' => $workspace->monthly_ai_credits,
            'projects_used' => $workspace->projects()->count(),
            'project_limit' => $workspace->max_projects,
            'storage_used_mb' => $this->storageUsedMb($workspace),
            'storage_limit_mb' => $workspace->max_storage_mb,
        ];
    }

    private function storageUsedMb(Workspace $workspace): int
    {
        $imagePaths = GeneratedImage::query()
            ->whereHas('post.project', fn ($query) => $query->where('workspace_id', $workspace->id))
            ->whereNotNull('image_path')
            ->pluck('image_path');
        $videoPaths = GeneratedVideo::query()
            ->whereHas('post.project', fn ($query) => $query->where('workspace_id', $workspace->id))
            ->whereNotNull('video_path')
            ->pluck('video_path');

        $bytes = $imagePaths
            ->merge($videoPaths)
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->unique()
            ->sum(function (string $path): int {
                $disk = Storage::disk('public');

                return $disk->exists($path) ? $disk->size($path) : 0;
            });

        return (int) ceil($bytes / 1024 / 1024);
    }
}
