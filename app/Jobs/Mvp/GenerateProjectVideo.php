<?php

namespace App\Jobs\Mvp;

use App\Enums\GeneratedVideoStatus;
use App\Models\GeneratedVideo;
use App\Models\User;
use App\Services\Mvp\VideoGenerationService;
use App\Services\UsageTrackingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateProjectVideo implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public int $uniqueFor = 1200;

    public function __construct(public int $generatedVideoId, public int $userId) {}

    /**
     * Execute the job.
     */
    public function handle(VideoGenerationService $videos, UsageTrackingService $usage): void
    {
        $video = GeneratedVideo::query()->with(['post.project.workspace'])->find($this->generatedVideoId);

        if (! $video instanceof GeneratedVideo) {
            return;
        }

        try {
            $video = $videos->generateQueued($video);

            if (! in_array($video->status, [GeneratedVideoStatus::Unavailable, GeneratedVideoStatus::Failed], true)
                && ! isset($video->metadata['credits_recorded_at'])
            ) {
                $usage->recordAiCredits(
                    $video->post->project->workspace,
                    User::query()->find($this->userId),
                    UsageTrackingService::VIDEO_GENERATION_CREDITS,
                    UsageTrackingService::CREDIT_ACTION_VIDEO_GENERATION,
                );

                $video->forceFill([
                    'metadata' => [
                        ...($video->metadata ?? []),
                        'credits_recorded_at' => now()->toIso8601String(),
                    ],
                ])->save();
            }
        } catch (Throwable $exception) {
            $video->forceFill([
                'status' => GeneratedVideoStatus::Failed,
                'error_message' => 'Video generation failed. Please try again.',
                'metadata' => [
                    ...($video->metadata ?? []),
                    'failed_at' => now()->toIso8601String(),
                ],
            ])->save();

            Log::warning('Queued project video generation failed', [
                'generated_video_id' => $video->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    public function uniqueId(): string
    {
        return (string) $this->generatedVideoId;
    }
}
