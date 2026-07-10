<?php

namespace App\Jobs\Mvp;

use App\Enums\GeneratedImageStatus;
use App\Models\Post;
use App\Models\User;
use App\Services\Mvp\ImageGenerationService;
use App\Services\Mvp\SceneGenerationService;
use App\Services\UsageTrackingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class GeneratePostImages implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public int $uniqueFor = 1200;

    public function __construct(public int $postId, public int $userId) {}

    /**
     * Execute the job.
     */
    public function handle(
        SceneGenerationService $scenes,
        ImageGenerationService $images,
        UsageTrackingService $usage,
    ): void {
        $post = Post::query()->with(['project.workspace'])->find($this->postId);

        if (! $post instanceof Post) {
            return;
        }

        $post->forceFill([
            'image_status' => Post::IMAGE_STATUS_GENERATING,
            'image_error_message' => null,
        ])->save();

        try {
            if (! $post->scenes()->exists()) {
                $scenes->generate($post, $post->global_style);
            }

            $sceneCount = $post->scenes()->count();
            $usage->assertHasAiCredits(
                $post->project->workspace,
                $sceneCount * UsageTrackingService::IMAGE_GENERATION_CREDITS,
                'images',
            );

            $images->prepareAll($post);
            $generated = $images->generateAll($post);
            $completedCount = $generated
                ->filter(fn ($image): bool => $image->status === GeneratedImageStatus::Completed)
                ->count();
            $failedCount = $generated->count() - $completedCount;
            $firstError = $generated->first(fn ($image): bool => filled($image->error_message))?->error_message;

            $post->forceFill([
                'image_status' => match (true) {
                    $completedCount === $generated->count() && $completedCount > 0 => Post::IMAGE_STATUS_COMPLETED,
                    $completedCount > 0 && $failedCount > 0 => Post::IMAGE_STATUS_PARTIAL,
                    default => Post::IMAGE_STATUS_FAILED,
                },
                'image_error_message' => $completedCount === 0
                    ? ($firstError ?: 'Image generation failed. Please try again.')
                    : ($failedCount > 0 ? $firstError : null),
            ])->save();

            if ($completedCount > 0) {
                $usage->recordAiCredits(
                    $post->project->workspace,
                    User::query()->find($this->userId),
                    $completedCount * UsageTrackingService::IMAGE_GENERATION_CREDITS,
                    UsageTrackingService::CREDIT_ACTION_IMAGE_GENERATION,
                );
            }
        } catch (Throwable $exception) {
            $post->forceFill([
                'image_status' => Post::IMAGE_STATUS_FAILED,
                'image_error_message' => $this->messageFor($exception, 'Image generation failed. Please try again.'),
            ])->save();

            Log::warning('Queued post image generation failed', [
                'post_id' => $post->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    public function uniqueId(): string
    {
        return (string) $this->postId;
    }

    private function messageFor(Throwable $exception, string $fallback): string
    {
        if ($exception instanceof ValidationException) {
            $message = collect($exception->errors())->flatten()->first();

            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        return $fallback;
    }
}
