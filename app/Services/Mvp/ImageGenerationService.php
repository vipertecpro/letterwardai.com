<?php

namespace App\Services\Mvp;

use App\Enums\GeneratedImageStatus;
use App\Models\GeneratedImage;
use App\Models\Post;
use App\Models\PostScene;
use App\Models\Project;
use App\Services\Mvp\ImageProviders\GeneratedImageResult;
use App\Services\Mvp\ImageProviders\ImageProvider;
use App\Services\Mvp\ImageProviders\ImageProviderUnavailableException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImageGenerationService
{
    public function __construct(private readonly ImageProvider $provider) {}

    public function generate(PostScene $scene, bool $replace = true): GeneratedImage
    {
        $post = $scene->post;
        $image = $replace
            ? $this->createOrReuseImage($scene)
            : $this->createNewImage($scene);
        $prompt = $this->buildPrompt($scene);

        $image->forceFill([
            'prompt' => $prompt,
            'status' => GeneratedImageStatus::Generating,
            'error_message' => null,
            'metadata' => [
                ...($image->metadata ?? []),
                'generated_for_scene' => $scene->id,
                'post_id' => $post->id,
                'started_at' => now()->toIso8601String(),
            ],
        ])->save();

        try {
            $result = $this->provider->generate($prompt, [
                'user' => (string) $post->user_id,
            ]);
        } catch (ImageProviderUnavailableException $exception) {
            return $this->markUnavailable($image, $exception);
        } catch (Throwable $exception) {
            Log::warning('Image generation failed', [
                'post_id' => $post->id,
                'post_scene_id' => $scene->id,
                'generated_image_id' => $image->id,
                'exception' => $exception->getMessage(),
            ]);

            return $this->markFailed($image, 'Image generation failed. Please try again or ask a super admin to review the AI provider settings.');
        }

        return $this->completeImage($image, $result);
    }

    /**
     * @return Collection<int, GeneratedImage>
     */
    public function prepareAll(Post $post): Collection
    {
        return $post->scenes()
            ->get()
            ->sortBy('scene_order')
            ->map(function (PostScene $scene): GeneratedImage {
                $image = $this->createOrReuseImage($scene);

                $image->forceFill([
                    'prompt' => $this->buildPrompt($scene),
                    'status' => GeneratedImageStatus::Pending,
                    'error_message' => null,
                    'metadata' => [
                        ...($image->metadata ?? []),
                        'queued_at' => now()->toIso8601String(),
                    ],
                ])->save();

                return $image;
            })
            ->values();
    }

    /**
     * @return Collection<int, GeneratedImage>
     */
    public function generateAll(Post $post): Collection
    {
        $images = $post->scenes()
            ->get()
            ->sortBy('scene_order')
            ->map(fn (PostScene $scene): GeneratedImage => $this->generate($scene, true))
            ->values();

        if ($images->contains(fn (GeneratedImage $image): bool => $image->status === GeneratedImageStatus::Completed)) {
            $post->project()->update([
                'current_step' => Project::STEP_GENERATE_VIDEO,
            ]);
        }

        return $images;
    }

    public function regenerate(GeneratedImage $image): GeneratedImage
    {
        $scene = $image->scene;

        if (! $scene instanceof PostScene) {
            return $this->markFailed($image, 'This image is not attached to a scene and cannot be regenerated.');
        }

        return $this->generate($scene, true);
    }

    private function createOrReuseImage(PostScene $scene): GeneratedImage
    {
        $image = $scene->images()
            ->latest()
            ->first();

        if ($image instanceof GeneratedImage) {
            return $image;
        }

        return $this->createNewImage($scene);
    }

    private function createNewImage(PostScene $scene): GeneratedImage
    {
        return $scene->images()->create([
            'post_id' => $scene->post_id,
            'post_scene_id' => $scene->id,
            'prompt' => '',
            'status' => GeneratedImageStatus::Pending,
        ]);
    }

    private function buildPrompt(PostScene $scene): string
    {
        return collect([
            trim((string) $scene->image_prompt),
            $scene->visual_style ? 'Visual style: '.trim((string) $scene->visual_style) : null,
            $scene->on_screen_text ? 'Include tasteful on-screen text: '.trim((string) $scene->on_screen_text) : null,
            'Create a polished, platform-ready marketing image. Avoid logos, watermarks, and unreadable text.',
        ])->filter()->implode("\n");
    }

    private function completeImage(GeneratedImage $image, GeneratedImageResult $result): GeneratedImage
    {
        $path = null;
        $url = $result->url;

        if (is_string($result->base64Image) && $result->base64Image !== '') {
            $stored = $this->storeBase64Image($image, $result);

            if ($stored === null) {
                return $this->markFailed($image, 'The image provider returned an invalid image payload.');
            }

            [$path, $url] = $stored;
        }

        $image->forceFill([
            'image_path' => $path,
            'image_url' => $url,
            'status' => GeneratedImageStatus::Completed,
            'error_message' => null,
            'metadata' => [
                ...($image->metadata ?? []),
                ...$result->metadata,
                'revised_prompt' => $result->revisedPrompt,
                'completed_at' => now()->toIso8601String(),
            ],
        ])->save();

        return $image;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function storeBase64Image(GeneratedImage $image, GeneratedImageResult $result): ?array
    {
        $bytes = base64_decode($result->base64Image ?? '', true);

        if ($bytes === false || $bytes === '') {
            return null;
        }

        $extension = match ($result->mimeType) {
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            default => 'png',
        };
        $path = 'generated-images/posts/'.$image->post_id.'/'.Str::uuid().'.'.$extension;

        if (! Storage::disk('public')->put($path, $bytes)) {
            return null;
        }

        return [$path, Storage::disk('public')->url($path)];
    }

    private function markUnavailable(GeneratedImage $image, ImageProviderUnavailableException $exception): GeneratedImage
    {
        $message = $exception->getMessage() !== ''
            ? $exception->getMessage()
            : 'Image generation is unavailable because the image provider is not configured.';

        $image->forceFill([
            'status' => GeneratedImageStatus::Unavailable,
            'error_message' => $message,
            'metadata' => [
                ...($image->metadata ?? []),
                'failed_at' => now()->toIso8601String(),
                'provider_status' => 'unavailable',
            ],
        ])->save();

        return $image;
    }

    private function markFailed(GeneratedImage $image, string $message): GeneratedImage
    {
        $image->forceFill([
            'status' => GeneratedImageStatus::Failed,
            'error_message' => $message,
            'metadata' => [
                ...($image->metadata ?? []),
                'failed_at' => now()->toIso8601String(),
            ],
        ])->save();

        return $image;
    }
}
