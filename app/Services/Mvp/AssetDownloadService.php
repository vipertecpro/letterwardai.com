<?php

namespace App\Services\Mvp;

use App\Enums\GeneratedImageStatus;
use App\Enums\GeneratedVideoStatus;
use App\Models\GeneratedImage;
use App\Models\GeneratedVideo;
use App\Models\Project;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AssetDownloadService
{
    public function completeProjectIfDownloadableAssetsExist(Project $project): bool
    {
        $post = $project->latestPost()
            ->with([
                'images:id,post_id,image_path,status',
                'videos:id,post_id,video_path,status',
            ])
            ->first();

        if (! $post) {
            return false;
        }

        $hasDownloadableImage = $post->images->contains(
            fn (GeneratedImage $image): bool => $this->imageIsDownloadable($image),
        );
        $hasDownloadableVideo = $post->videos->contains(
            fn (GeneratedVideo $video): bool => $this->videoIsDownloadable($video),
        );

        if (! $hasDownloadableImage && ! $hasDownloadableVideo) {
            return false;
        }

        $this->markProjectCompleted($project);

        return true;
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function imageDownload(GeneratedImage $image): array
    {
        if ($image->status !== GeneratedImageStatus::Completed) {
            throw new FileNotFoundException('Image download is unavailable until image generation is complete.');
        }

        if (! is_string($image->image_path) || $image->image_path === '') {
            throw new FileNotFoundException('Image download is unavailable because the generated file is missing.');
        }

        if (! Storage::disk('public')->exists($image->image_path)) {
            throw new FileNotFoundException('Image download is unavailable because the generated file could not be found.');
        }

        $this->markProjectCompleted($image->post->project);

        return [$image->image_path, $this->filename('letterward-image-'.$image->id, $image->image_path)];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function videoDownload(GeneratedVideo $video): array
    {
        if (in_array($video->status, [GeneratedVideoStatus::Queued, GeneratedVideoStatus::Generating], true)) {
            throw new FileNotFoundException('Video generation is still processing.');
        }

        if ($video->status !== GeneratedVideoStatus::Completed) {
            throw new FileNotFoundException('Video download is unavailable.');
        }

        if (! is_string($video->video_path) || $video->video_path === '') {
            throw new FileNotFoundException('Video download is unavailable because the final file has not been fetched yet.');
        }

        if (! Storage::disk('public')->exists($video->video_path)) {
            throw new FileNotFoundException('Video download is unavailable because the generated file could not be found.');
        }

        $this->markProjectCompleted($video->post->project);

        return [$video->video_path, $this->filename('letterward-video-'.$video->id, $video->video_path)];
    }

    private function markProjectCompleted(Project $project): void
    {
        if ($project->current_step === Project::STEP_COMPLETED) {
            return;
        }

        $project->forceFill([
            'current_step' => Project::STEP_COMPLETED,
        ])->save();
    }

    private function imageIsDownloadable(GeneratedImage $image): bool
    {
        return $image->status === GeneratedImageStatus::Completed
            && is_string($image->image_path)
            && $image->image_path !== ''
            && Storage::disk('public')->exists($image->image_path);
    }

    private function videoIsDownloadable(GeneratedVideo $video): bool
    {
        return $video->status === GeneratedVideoStatus::Completed
            && is_string($video->video_path)
            && $video->video_path !== ''
            && Storage::disk('public')->exists($video->video_path);
    }

    private function filename(string $base, string $path): string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $name = Str::slug($base);

        return $extension !== ''
            ? $name.'.'.$extension
            : $name;
    }
}
