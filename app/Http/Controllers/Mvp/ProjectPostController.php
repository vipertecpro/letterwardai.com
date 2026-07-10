<?php

namespace App\Http\Controllers\Mvp;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mvp\GenerateProjectPostRequest;
use App\Http\Requests\Mvp\UpdatePostRequest;
use App\Jobs\Mvp\GenerateProjectPost;
use App\Models\Post;
use App\Models\Project;
use App\Services\Mvp\PostService;
use App\Services\Mvp\ProjectChannelService;
use App\Services\UsageTrackingService;
use Illuminate\Http\RedirectResponse;

class ProjectPostController extends Controller
{
    public function generate(
        GenerateProjectPostRequest $request,
        Project $project,
        ProjectChannelService $channels,
        UsageTrackingService $usage,
    ): RedirectResponse {
        $usage->assertHasAiCredits($project->workspace, UsageTrackingService::POST_GENERATION_CREDITS, 'credits');

        if ($project->posts()
            ->whereIn('status', [PostStatus::Queued->value, PostStatus::Generating->value])
            ->exists()
        ) {
            return back()->with('toast', [
                'type' => 'info',
                'message' => 'Post generation is already underway.',
            ]);
        }

        $validated = $request->validated();
        $selectedChannels = $this->selectedChannels($validated);
        $targetPlatform = $selectedChannels[0]
            ?? ($validated['target_platform'] ?? $project->target_platform);

        $project->forceFill([
            'name' => $validated['name'] ?? $project->name,
            'description' => $validated['description'] ?? $project->description,
            'target_platform' => $targetPlatform,
            'tone' => $validated['tone'] ?? $project->tone,
            'current_step' => Project::STEP_GENERATE_POST,
        ])->save();

        $channels->sync($project, $selectedChannels, is_string($targetPlatform) ? $targetPlatform : null);

        $post = $project->posts()->create([
            'user_id' => $request->user()->id,
            'title' => $project->name,
            'body' => (string) $validated['raw_idea'],
            'target_platform' => $targetPlatform,
            'tone' => $validated['tone'] ?? $project->tone,
            'content_type' => 'Generated post',
            'call_to_action' => $validated['call_to_action'] ?? null,
            'status' => PostStatus::Queued,
        ]);

        GenerateProjectPost::dispatch($post->id)->afterCommit();

        return to_route('app.projects.show', $project)->with('toast', [
            'type' => 'info',
            'message' => 'Post generation queued.',
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post, PostService $posts): RedirectResponse
    {
        $validated = $request->validated();

        $post->fill([
            'title' => (string) $validated['title'],
            'improved_title' => (string) $validated['title'],
            'improved_body' => (string) $validated['improved_body'],
            'call_to_action' => $validated['call_to_action'] ?? null,
            'hashtags' => $posts->hashtagsFromInput($validated['hashtags'] ?? ''),
        ])->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Post saved.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<string>
     */
    private function selectedChannels(array $validated): array
    {
        $channels = $validated['channels'] ?? [];

        if (! is_array($channels)) {
            return [];
        }

        return array_values(array_filter(
            $channels,
            fn (mixed $channel): bool => is_string($channel) && trim($channel) !== '',
        ));
    }
}
