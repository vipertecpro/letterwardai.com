<?php

namespace App\Jobs\Mvp;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\Project;
use App\Services\Mvp\PostAiService;
use App\Services\UsageTrackingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class GenerateProjectPost implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public int $tries = 1;

    public int $uniqueFor = 600;

    public function __construct(public int $postId) {}

    /**
     * Execute the job.
     */
    public function handle(PostAiService $postAi, UsageTrackingService $usage): void
    {
        $post = Post::query()->with(['project.workspace', 'user'])->find($this->postId);

        if (! $post instanceof Post || $post->status === PostStatus::Ready) {
            return;
        }

        $post->forceFill([
            'status' => PostStatus::Generating,
            'error_message' => null,
        ])->save();

        try {
            $generated = $postAi->generate($post->project, [
                'raw_idea' => $post->body,
                'target_platform' => $post->target_platform,
                'tone' => $post->tone,
                'call_to_action' => $post->call_to_action,
            ]);

            DB::transaction(function () use ($generated, $post, $usage): void {
                $post->forceFill([
                    'title' => $generated['title'],
                    'improved_title' => $generated['title'],
                    'improved_body' => $generated['improved_body'],
                    'hashtags' => $generated['hashtags'],
                    'status' => PostStatus::Ready,
                    'error_message' => null,
                ])->save();

                $usage->recordAiCredits(
                    $post->project->workspace,
                    $post->user,
                    UsageTrackingService::POST_GENERATION_CREDITS,
                    UsageTrackingService::CREDIT_ACTION_POST_GENERATION,
                );

                $post->project->forceFill([
                    'current_step' => Project::STEP_GENERATE_IMAGES,
                ])->save();
            });
        } catch (Throwable $exception) {
            $post->forceFill([
                'status' => PostStatus::Failed,
                'error_message' => $this->messageFor($exception, 'Post generation failed. Please try again.'),
            ])->save();

            Log::warning('Queued project post generation failed', [
                'post_id' => $post->id,
                'project_id' => $post->project_id,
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
