<?php

namespace App\Http\Controllers\Mvp;

use App\Enums\GeneratedVideoStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mvp\GenerateProjectVideoRequest;
use App\Jobs\Mvp\GenerateProjectVideo;
use App\Models\GeneratedVideo;
use App\Models\Project;
use App\Models\Workspace;
use App\Services\Mvp\VideoGenerationService;
use App\Services\UsageTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectVideoController extends Controller
{
    public function generate(
        GenerateProjectVideoRequest $request,
        Project $project,
        VideoGenerationService $videos,
        UsageTrackingService $usage,
    ): RedirectResponse {
        $usage->assertHasAiCredits($project->workspace, UsageTrackingService::VIDEO_GENERATION_CREDITS, 'video');

        if ($project->latestPost?->videos()
            ->whereIn('status', [GeneratedVideoStatus::Queued->value, GeneratedVideoStatus::Generating->value])
            ->exists()
        ) {
            return back()->with('toast', [
                'type' => 'info',
                'message' => 'Video generation is already underway.',
            ]);
        }

        $video = $videos->queue($project, $request->validated());
        GenerateProjectVideo::dispatch($video->id, $request->user()->id)->afterCommit();

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Video generation queued.',
        ]);
    }

    public function refresh(
        Request $request,
        GeneratedVideo $generatedVideo,
        VideoGenerationService $videos,
    ): RedirectResponse {
        $workspace = $request->attributes->get('currentWorkspace');

        abort_unless($workspace instanceof Workspace, 403);
        abort_unless((int) $generatedVideo->post?->project()->value('workspace_id') === $workspace->id, 404);
        abort_unless($request->user()?->can('update', $generatedVideo), 403);

        $video = $videos->refresh($generatedVideo);

        if (in_array($video->status, [GeneratedVideoStatus::Unavailable, GeneratedVideoStatus::Failed], true)) {
            return back()->withErrors([
                'video' => $video->error_message ?: 'Video generation is unavailable.',
            ]);
        }

        return back()->with('toast', [
            'type' => $video->status === GeneratedVideoStatus::Completed ? 'success' : 'info',
            'message' => $video->status === GeneratedVideoStatus::Completed
                ? 'Video is ready.'
                : 'Video is still processing.',
        ]);
    }
}
