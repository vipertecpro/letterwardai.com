<?php

namespace App\Services\Mvp;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;

class ProjectPurgeService
{
    public function purge(Project $project): void
    {
        $project->loadMissing([
            'posts.images:id,post_id,image_path,metadata',
            'posts.videos:id,post_id,video_path,metadata',
        ]);

        foreach ($project->posts as $post) {
            foreach ($post->images as $image) {
                $this->deletePublicPath($image->image_path);
            }

            foreach ($post->videos as $video) {
                $this->deletePublicPath($video->video_path);
                $this->deletePublicPath($video->metadata['reference_image_path'] ?? null);
            }
        }

        $project->forceDelete();
    }

    private function deletePublicPath(mixed $path): void
    {
        if (! is_string($path) || $path === '') {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
