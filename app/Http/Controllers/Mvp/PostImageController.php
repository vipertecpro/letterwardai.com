<?php

namespace App\Http\Controllers\Mvp;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mvp\GeneratePostImagesRequest;
use App\Jobs\Mvp\GeneratePostImages;
use App\Models\Post;
use App\Services\Mvp\ImageGenerationService;
use App\Services\UsageTrackingService;
use Illuminate\Http\RedirectResponse;

class PostImageController extends Controller
{
    public function store(
        GeneratePostImagesRequest $request,
        Post $post,
        ImageGenerationService $images,
        UsageTrackingService $usage,
    ): RedirectResponse {
        if (in_array($post->image_status, [Post::IMAGE_STATUS_QUEUED, Post::IMAGE_STATUS_GENERATING], true)) {
            return back()->with('toast', [
                'type' => 'info',
                'message' => 'Image generation is already underway.',
            ]);
        }

        $sceneCount = $post->scenes()->count();
        $usage->assertHasAiCredits(
            $post->project->workspace,
            max(1, $sceneCount) * UsageTrackingService::IMAGE_GENERATION_CREDITS,
            'images',
        );

        $post->forceFill([
            'image_status' => Post::IMAGE_STATUS_QUEUED,
            'image_error_message' => null,
        ])->save();

        if ($sceneCount > 0) {
            $images->prepareAll($post);
        }

        GeneratePostImages::dispatch($post->id, $request->user()->id)->afterCommit();

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Image generation queued.',
        ]);
    }
}
