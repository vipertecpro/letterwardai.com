<?php

namespace App\Services\Mvp;

use App\Enums\GeneratedImageStatus;
use App\Enums\GeneratedVideoStatus;
use App\Models\GeneratedImage;
use App\Models\GeneratedVideo;
use App\Models\Project;
use App\Services\Mvp\VideoProviders\GeneratedVideoResult;
use App\Services\Mvp\VideoProviders\VideoProvider;
use App\Services\Mvp\VideoProviders\VideoProviderException;
use App\Services\Mvp\VideoProviders\VideoProviderUnavailableException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class VideoGenerationService
{
    public function __construct(private readonly VideoProvider $provider) {}

    /**
     * @param  array{title?: string|null, aspect_ratio?: string|null, duration_seconds?: int|null}  $attributes
     */
    public function queue(Project $project, array $attributes = []): GeneratedVideo
    {
        $post = $project->latestPost()->first();

        if (! $post) {
            throw ValidationException::withMessages([
                'video' => 'Generate a post before creating a video.',
            ]);
        }

        $images = $post->images()
            ->where('post_id', $post->id)
            ->where('is_selected', true)
            ->where('status', GeneratedImageStatus::Completed->value)
            ->orderBy('id')
            ->get();

        if ($images->isEmpty()) {
            throw ValidationException::withMessages([
                'video' => 'Select at least one completed image before creating a video.',
            ]);
        }

        return $post->videos()->create([
            'title' => $attributes['title'] ?? $post->title.' video',
            'aspect_ratio' => $attributes['aspect_ratio'] ?? '9:16',
            'duration_seconds' => $attributes['duration_seconds'] ?? (int) config('services.openai.video_seconds', 4),
            'caption_style' => 'Clean text overlays',
            'include_captions' => true,
            'include_music' => false,
            'include_voiceover' => false,
            'status' => GeneratedVideoStatus::Queued,
            'metadata' => [
                'selected_image_ids' => $images->pluck('id')->values()->all(),
                'requested_at' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * @param  array{title?: string|null, aspect_ratio?: string|null, duration_seconds?: int|null}  $attributes
     */
    public function generate(Project $project, array $attributes = []): GeneratedVideo
    {
        return $this->generateQueued($this->queue($project, $attributes));
    }

    public function generateQueued(GeneratedVideo $video): GeneratedVideo
    {
        $video->loadMissing('post.project');
        $post = $video->post;
        $project = $post->project;
        $metadataImageIds = $video->metadata['selected_image_ids'] ?? [];

        if (! is_array($metadataImageIds)) {
            $metadataImageIds = [];
        }

        $selectedImageIds = array_values(array_map(
            fn (mixed $id): int => is_int($id) ? $id : (int) $id,
            array_filter(
                $metadataImageIds,
                fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id)),
            ),
        ));

        if ($selectedImageIds === []) {
            return $this->markFailed($video, 'The selected video references are no longer available.');
        }

        $images = $post->images()
            ->whereKey($selectedImageIds)
            ->where('is_selected', true)
            ->where('status', GeneratedImageStatus::Completed->value)
            ->orderBy('id')
            ->get();

        if ($images->isEmpty()) {
            return $this->markFailed($video, 'Select at least one completed image before creating a video.');
        }

        $videoSize = (string) config('services.openai.video_size', '720x1280');
        $video->forceFill([
            'status' => GeneratedVideoStatus::Generating,
            'error_message' => null,
        ])->save();

        try {
            $result = $this->provider->generate(
                $this->buildPrompt($project, $images),
                $this->references($images, $videoSize),
                [
                    'user' => (string) $post->user_id,
                    'seconds' => $video->duration_seconds,
                    'size' => $videoSize,
                ],
            );
        } catch (VideoProviderUnavailableException $exception) {
            return $this->markUnavailable($video, $exception);
        } catch (VideoProviderException $exception) {
            Log::warning('Video generation provider failed', [
                'project_id' => $project->id,
                'post_id' => $post->id,
                'generated_video_id' => $video->id,
                ...$exception->metadata(),
            ]);

            return $this->markFailed($video, $exception->getMessage(), $exception->metadata());
        } catch (Throwable $exception) {
            Log::warning('Video generation failed', [
                'project_id' => $project->id,
                'post_id' => $post->id,
                'generated_video_id' => $video->id,
                'exception' => $exception->getMessage(),
            ]);

            return $this->markFailed($video, 'Video generation failed. Please try again or ask a super admin to review the AI provider settings.', [
                'provider_error_message' => $exception->getMessage(),
            ]);
        }

        return $this->completeVideo($project, $video, $result);
    }

    public function refresh(GeneratedVideo $video): GeneratedVideo
    {
        $post = $video->post;
        $project = $post?->project;
        $providerVideoId = $video->metadata['provider_video_id'] ?? null;

        if (! $project instanceof Project || ! is_string($providerVideoId) || $providerVideoId === '') {
            return $this->markFailed($video, 'Video draft status cannot be refreshed because the processing reference is missing.');
        }

        try {
            $result = $this->provider->retrieve($providerVideoId);
            $status = $this->statusFromProvider($result->status);

            if ($status === GeneratedVideoStatus::Completed) {
                $stored = $this->storeVideoContent($video, $this->provider->downloadContent($providerVideoId));

                if ($stored === null) {
                    return $this->markFailed($video, 'The video provider returned an invalid video payload.');
                }

                [$path, $url] = $stored;

                $result = new GeneratedVideoResult(
                    providerVideoId: $result->providerVideoId,
                    status: $result->status,
                    videoUrl: $url,
                    videoPath: $path,
                    metadata: $result->metadata,
                );
            }
        } catch (VideoProviderUnavailableException $exception) {
            return $this->markUnavailable($video, $exception);
        } catch (VideoProviderException $exception) {
            Log::warning('Video refresh provider failed', [
                'generated_video_id' => $video->id,
                'provider_video_id' => $providerVideoId,
                ...$exception->metadata(),
            ]);

            return $this->markFailed($video, $exception->getMessage(), $exception->metadata());
        } catch (Throwable $exception) {
            Log::warning('Video refresh failed', [
                'generated_video_id' => $video->id,
                'provider_video_id' => $providerVideoId,
                'exception' => $exception->getMessage(),
            ]);

            return $this->markFailed($video, 'Video refresh failed. Please try again or ask a super admin to review the AI provider settings.', [
                'provider_error_message' => $exception->getMessage(),
            ]);
        }

        return $this->completeVideo($project, $video, $result);
    }

    /**
     * @param  Collection<int, GeneratedImage>  $images
     */
    private function buildPrompt(Project $project, Collection $images): string
    {
        $post = $project->latestPost()->firstOrFail();

        return collect([
            'Create a polished short-form marketing video from the selected generated images.',
            'Project: '.$project->name,
            'Post title: '.$post->title,
            'Post body: '.($post->improved_body ?: $post->body),
            $post->target_platform ? 'Target platform: '.$post->target_platform : null,
            $post->tone ? 'Tone: '.$post->tone : null,
            $post->call_to_action ? 'Call to action: '.$post->call_to_action : null,
            'Use the selected images as visual references in this order: '.$images->pluck('id')->implode(', '),
            'Keep motion smooth, premium, business-focused, and readable. Do not add logos or watermarks.',
        ])->filter()->implode("\n");
    }

    /**
     * @param  Collection<int, GeneratedImage>  $images
     * @return array<int, array{id: int, url: string|null, prompt: string|null, prepared_path?: string|null, original_url?: string|null}>
     */
    private function references(Collection $images, string $videoSize): array
    {
        return $images
            ->map(fn (GeneratedImage $image): array => $this->referenceForImage($image, $videoSize))
            ->values()
            ->all();
    }

    /**
     * @return array{id: int, url: string|null, prompt: string|null, prepared_path?: string|null, original_url?: string|null}
     */
    private function referenceForImage(GeneratedImage $image, string $videoSize): array
    {
        $prepared = $this->prepareReferenceImage($image, $videoSize);

        if ($prepared !== null) {
            return [
                'id' => $image->id,
                'url' => $prepared['url'],
                'prompt' => $image->prompt,
                'prepared_path' => $prepared['path'],
                'original_url' => $image->image_url,
            ];
        }

        return [
            'id' => $image->id,
            'url' => $image->image_url,
            'prompt' => $image->prompt,
        ];
    }

    /**
     * @return array{path: string, url: string}|null
     */
    private function prepareReferenceImage(GeneratedImage $image, string $videoSize): ?array
    {
        if (! is_string($image->image_path) || $image->image_path === '') {
            return null;
        }

        if (! preg_match('/^(?<width>\d+)x(?<height>\d+)$/', $videoSize, $matches)) {
            return null;
        }

        if (! Storage::disk('public')->exists($image->image_path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($image->image_path);
        $source = @imagecreatefromstring($bytes);

        if ($source === false) {
            return null;
        }

        $targetWidth = (int) $matches['width'];
        $targetHeight = (int) $matches['height'];
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        if ($targetWidth < 1 || $targetHeight < 1) {
            imagedestroy($source);

            return null;
        }

        $scale = min($targetWidth / $sourceWidth, $targetHeight / $sourceHeight);
        $scaledWidth = (int) round($sourceWidth * $scale);
        $scaledHeight = (int) round($sourceHeight * $scale);
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        $background = imagecolorallocate($target, 255, 255, 255);

        if ($background === false) {
            imagedestroy($source);
            imagedestroy($target);

            return null;
        }

        imagefill($target, 0, 0, $background);
        imagecopyresampled(
            $target,
            $source,
            (int) floor(($targetWidth - $scaledWidth) / 2),
            (int) floor(($targetHeight - $scaledHeight) / 2),
            0,
            0,
            $scaledWidth,
            $scaledHeight,
            $sourceWidth,
            $sourceHeight,
        );

        ob_start();
        $encoded = imagepng($target);
        $png = ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        if (! $encoded || $png === '') {
            return null;
        }

        $path = 'generated-videos/references/posts/'.$image->post_id.'/'.Str::uuid().'.png';

        if (! Storage::disk('public')->put($path, $png)) {
            return null;
        }

        return [
            'path' => $path,
            'url' => $this->absolutePublicUrl(Storage::disk('public')->url($path), $image->image_url),
        ];
    }

    private function absolutePublicUrl(string $url, ?string $sourceUrl = null): string
    {
        if (is_string($sourceUrl) && $this->isHttpsUrl($sourceUrl)) {
            $sourceParts = parse_url($sourceUrl);
            $urlPath = parse_url($url, PHP_URL_PATH);

            if (is_string($sourceParts['scheme'] ?? null)
                && is_string($sourceParts['host'] ?? null)
                && is_string($urlPath)
                && $urlPath !== ''
            ) {
                $port = isset($sourceParts['port']) ? ':'.$sourceParts['port'] : '';

                return $sourceParts['scheme'].'://'.$sourceParts['host'].$port.$urlPath;
            }
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return rtrim((string) config('app.url'), '/').'/'.ltrim($url, '/');
    }

    private function isHttpsUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && parse_url($url, PHP_URL_SCHEME) === 'https'
            && is_string(parse_url($url, PHP_URL_HOST));
    }

    private function completeVideo(Project $project, GeneratedVideo $video, GeneratedVideoResult $result): GeneratedVideo
    {
        $status = $this->statusFromProvider($result->status);

        $video->forceFill([
            'status' => $status,
            'video_path' => $result->videoPath,
            'video_url' => $result->videoUrl,
            'error_message' => $status === GeneratedVideoStatus::Failed
                ? ($result->errorMessage ?: 'Video generation failed at the provider.')
                : null,
            'metadata' => [
                ...($video->metadata ?? []),
                ...$result->metadata,
                'provider_video_id' => $result->providerVideoId,
                'provider_status' => $result->status,
                'accepted_at' => now()->toIso8601String(),
                ...($status === GeneratedVideoStatus::Completed ? [
                    'completed_at' => now()->toIso8601String(),
                ] : []),
            ],
        ])->save();

        if ($status === GeneratedVideoStatus::Completed && ($video->video_path || $video->video_url)) {
            $project->forceFill([
                'current_step' => Project::STEP_DOWNLOADS,
            ])->save();
        }

        return $video;
    }

    private function statusFromProvider(string $status): GeneratedVideoStatus
    {
        return match ($status) {
            'completed', 'succeeded' => GeneratedVideoStatus::Completed,
            'in_progress', 'running', 'processing' => GeneratedVideoStatus::Generating,
            'failed', 'cancelled', 'canceled' => GeneratedVideoStatus::Failed,
            default => GeneratedVideoStatus::Queued,
        };
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function storeVideoContent(GeneratedVideo $video, string $bytes): ?array
    {
        if ($bytes === '') {
            return null;
        }

        $path = 'generated-videos/posts/'.$video->post_id.'/'.Str::uuid().'.mp4';

        if (! Storage::disk('public')->put($path, $bytes)) {
            return null;
        }

        return [$path, Storage::disk('public')->url($path)];
    }

    private function markUnavailable(GeneratedVideo $video, VideoProviderUnavailableException $exception): GeneratedVideo
    {
        $message = $exception->getMessage() !== ''
            ? $exception->getMessage()
            : 'Video generation is unavailable because the video provider is not configured.';

        $video->forceFill([
            'status' => GeneratedVideoStatus::Unavailable,
            'error_message' => $message,
            'metadata' => [
                ...($video->metadata ?? []),
                'failed_at' => now()->toIso8601String(),
                'provider_status' => 'unavailable',
            ],
        ])->save();

        return $video;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function markFailed(GeneratedVideo $video, string $message, array $metadata = []): GeneratedVideo
    {
        $video->forceFill([
            'status' => GeneratedVideoStatus::Failed,
            'error_message' => $message,
            'metadata' => [
                ...($video->metadata ?? []),
                ...$metadata,
                'failed_at' => now()->toIso8601String(),
                'provider_status' => $metadata['provider_status'] ?? 'failed',
            ],
        ])->save();

        return $video;
    }
}
