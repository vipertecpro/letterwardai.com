<?php

namespace App\Http\Controllers\Mvp;

use App\Enums\GeneratedImageStatus;
use App\Enums\GeneratedVideoStatus;
use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mvp\StoreProjectRequest;
use App\Http\Requests\Mvp\UpdateProjectRequest;
use App\Models\Channel;
use App\Models\GeneratedImage;
use App\Models\GeneratedVideo;
use App\Models\Post;
use App\Models\Project;
use App\Models\Workspace;
use App\Services\Mvp\AssetDownloadService;
use App\Services\Mvp\ProjectChannelService;
use App\Services\Mvp\ProjectPurgeService;
use App\Services\Platform\PlatformSettingsService;
use App\Services\UsageTrackingService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function dashboard(Request $request, WorkspaceProvisioner $workspaces): Response
    {
        $workspace = $this->currentWorkspace($request, $workspaces);

        abort_unless($request->user()->can('viewAny', Project::class), 403);

        $projectQuery = $workspace->projects()
            ->select($this->projectListColumns())
            ->with(['channels:id,name,slug'])
            ->withCount([
                'generatedImages as generated_images_count' => fn ($query) => $query->where('generated_images.status', GeneratedImageStatus::Completed->value),
                'generatedVideos as generated_videos_count' => fn ($query) => $query->where('generated_videos.status', GeneratedVideoStatus::Completed->value),
                'posts as generated_posts_count' => fn ($query) => $query->where('posts.status', PostStatus::Ready->value),
            ]);

        $recentProjects = (clone $projectQuery)
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $continueProjects = (clone $projectQuery)
            ->where('current_step', '!=', Project::STEP_COMPLETED)
            ->latest('updated_at')
            ->limit(4)
            ->get();

        $generatedAssets = Post::query()
            ->whereHas('project', fn ($query) => $query->where('workspace_id', $workspace->id))
            ->where('status', PostStatus::Ready->value)
            ->count()
            + GeneratedImage::query()
                ->whereHas('post.project', fn ($query) => $query->where('workspace_id', $workspace->id))
                ->where('status', GeneratedImageStatus::Completed->value)
                ->count()
            + GeneratedVideo::query()
                ->whereHas('post.project', fn ($query) => $query->where('workspace_id', $workspace->id))
                ->where('status', GeneratedVideoStatus::Completed->value)
                ->count();

        return Inertia::render('dashboard', [
            'continueProjects' => $continueProjects,
            'recentProjects' => $recentProjects,
            'metrics' => [
                'active_projects' => $workspace->projects()->count(),
                'generated_assets' => $generatedAssets,
            ],
        ]);
    }

    public function create(Request $request, WorkspaceProvisioner $workspaces): Response
    {
        $workspace = $this->currentWorkspace($request, $workspaces);

        abort_unless($request->user()->can('create', [Project::class, $workspace]), 403);

        return Inertia::render('projects/create', [
            'initialIdea' => $request->string('idea')->toString(),
            'options' => $this->options(),
        ]);
    }

    public function index(Request $request, WorkspaceProvisioner $workspaces): Response
    {
        $workspace = $this->currentWorkspace($request, $workspaces);

        abort_unless($request->user()->can('viewAny', Project::class), 403);

        $tab = $request->string('tab')->toString() === 'archived' ? 'archived' : 'active';
        $search = trim($request->string('search')->toString());
        $channel = trim($request->string('channel')->toString());
        $stage = trim($request->string('stage')->toString());
        $sort = $request->string('sort')->toString();

        if (! in_array($sort, ['newest', 'oldest', 'updated'], true)) {
            $sort = 'updated';
        }

        $projects = $workspace->projects()
            ->when($tab === 'archived', fn ($query) => $query->onlyTrashed())
            ->select($this->projectListColumns())
            ->with(['channels:id,name,slug'])
            ->withCount([
                'generatedImages as generated_images_count' => fn ($query) => $query->where('generated_images.status', GeneratedImageStatus::Completed->value),
                'generatedVideos as generated_videos_count' => fn ($query) => $query->where('generated_videos.status', GeneratedVideoStatus::Completed->value),
                'posts as generated_posts_count' => fn ($query) => $query->where('posts.status', PostStatus::Ready->value),
            ])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->when($channel !== '', fn ($query) => $query->whereHas('channels', function ($query) use ($channel): void {
                $query->where('name', $channel)->orWhere('slug', $channel);
            }))
            ->when($stage !== '', fn ($query) => $query->where('current_step', $stage))
            ->when($sort === 'oldest', fn ($query) => $query->oldest())
            ->when($sort === 'newest', fn ($query) => $query->latest())
            ->when($sort === 'updated', fn ($query) => $query->latest('updated_at'))
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('projects/index', [
            'projects' => $projects,
            'tab' => $tab,
            'filters' => [
                'search' => $search,
                'channel' => $channel,
                'stage' => $stage,
                'sort' => $sort,
            ],
            'options' => $this->options(),
        ]);
    }

    public function store(
        StoreProjectRequest $request,
        WorkspaceProvisioner $workspaces,
        ProjectChannelService $channels,
        UsageTrackingService $usage,
    ): RedirectResponse {
        $workspace = $this->currentWorkspace($request, $workspaces);
        $usage->assertCanCreateProject($workspace);
        $validated = $request->validated();
        $selectedChannels = $this->selectedChannels($validated);
        $targetPlatform = $selectedChannels[0] ?? ($validated['target_platform'] ?? null);

        $project = $workspace->projects()->create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'target_platform' => $targetPlatform,
            'tone' => $validated['tone'] ?? null,
            'status' => Project::STATUS_DRAFT,
            'current_step' => Project::STEP_PROJECT,
        ]);

        $channels->sync($project, $selectedChannels, is_string($targetPlatform) ? $targetPlatform : null);

        return to_route('app.projects.show', $project)->with('toast', [
            'type' => 'success',
            'message' => 'Project created.',
        ]);
    }

    public function update(
        UpdateProjectRequest $request,
        Project $project,
        WorkspaceProvisioner $workspaces,
        ProjectChannelService $channels,
    ): RedirectResponse {
        $workspace = $this->currentWorkspace($request, $workspaces);

        abort_unless((int) $project->workspace_id === $workspace->id, 404);

        $validated = $request->validated();
        $selectedChannels = $this->selectedChannels($validated);
        $targetPlatform = $selectedChannels[0] ?? ($validated['target_platform'] ?? null);

        $project->forceFill([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'target_platform' => $targetPlatform,
            'tone' => $validated['tone'] ?? null,
        ])->save();

        $channels->sync($project, $selectedChannels, is_string($targetPlatform) ? $targetPlatform : null);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Project brief saved.',
        ]);
    }

    public function destroy(Request $request, Project $project, WorkspaceProvisioner $workspaces): RedirectResponse
    {
        $workspace = $this->currentWorkspace($request, $workspaces);

        abort_unless((int) $project->workspace_id === $workspace->id, 404);
        abort_unless($request->user()->can('delete', $project), 403);

        $project->forceFill(['status' => Project::STATUS_ARCHIVED])->save();
        $project->delete();

        return to_route('app.projects.index')->with('toast', [
            'type' => 'success',
            'message' => 'Project moved to archive.',
        ]);
    }

    public function restore(Request $request, Project $project, WorkspaceProvisioner $workspaces): RedirectResponse
    {
        $workspace = $this->currentWorkspace($request, $workspaces);

        abort_unless((int) $project->workspace_id === $workspace->id, 404);
        abort_unless($request->user()->can('restore', $project), 403);

        $project->restore();
        $project->forceFill(['status' => Project::STATUS_DRAFT])->save();

        return to_route('app.projects.show', $project)->with('toast', [
            'type' => 'success',
            'message' => 'Project restored.',
        ]);
    }

    public function forceDestroy(
        Request $request,
        Project $project,
        WorkspaceProvisioner $workspaces,
        ProjectPurgeService $purge,
    ): RedirectResponse {
        $workspace = $this->currentWorkspace($request, $workspaces);

        abort_unless((int) $project->workspace_id === $workspace->id, 404);
        abort_unless($project->trashed(), 404);
        abort_unless($request->user()->can('forceDelete', $project), 403);

        $purge->purge($project);

        return to_route('app.projects.index')->with('toast', [
            'type' => 'success',
            'message' => 'Project permanently deleted.',
        ]);
    }

    public function show(
        Request $request,
        Project $project,
        WorkspaceProvisioner $workspaces,
        PlatformSettingsService $platformSettings,
        AssetDownloadService $downloads,
    ): Response {
        $workspace = $this->currentWorkspace($request, $workspaces);

        abort_unless((int) $project->workspace_id === $workspace->id, 404);

        abort_unless($request->user()->can('view', $project), 403);

        $project->load([
            'user:id,name',
            'channels.settings',
            'latestPost' => fn ($query) => $query
                ->select([
                    'posts.id',
                    'posts.project_id',
                    'posts.user_id',
                    'posts.title',
                    'posts.body',
                    'posts.improved_title',
                    'posts.improved_body',
                    'posts.target_platform',
                    'posts.tone',
                    'posts.call_to_action',
                    'posts.global_style',
                    'posts.hashtags',
                    'posts.status',
                    'posts.error_message',
                    'posts.image_status',
                    'posts.image_error_message',
                    'posts.created_at',
                    'posts.updated_at',
                ])
                ->with([
                    'scenes:id,post_id,scene_order,title,description,image_prompt,on_screen_text,caption,visual_style',
                    'images:id,post_id,post_scene_id,prompt,image_path,image_url,is_selected,status,error_message,metadata,created_at,updated_at',
                    'videos:id,post_id,title,aspect_ratio,duration_seconds,video_path,video_url,status,error_message,metadata,created_at,updated_at',
                ]),
        ]);

        $downloads->completeProjectIfDownloadableAssetsExist($project);

        $aiSettings = $platformSettings->aiSettings();
        $post = $project->getRelationValue('latestPost');
        $latestVideo = $post instanceof Post
            ? $post->videos->sortByDesc('id')->first()
            : null;
        $imageStatus = $post instanceof Post ? $post->image_status : Post::IMAGE_STATUS_NOT_STARTED;

        if ($post instanceof Post && $imageStatus === Post::IMAGE_STATUS_NOT_STARTED && $post->images->isNotEmpty()) {
            $completedImages = $post->images
                ->filter(fn (GeneratedImage $image): bool => $image->status === GeneratedImageStatus::Completed)
                ->count();
            $imageStatus = match (true) {
                $completedImages === $post->images->count() => Post::IMAGE_STATUS_COMPLETED,
                $completedImages > 0 => Post::IMAGE_STATUS_PARTIAL,
                $post->images->contains(fn (GeneratedImage $image): bool => in_array($image->status, [GeneratedImageStatus::Pending, GeneratedImageStatus::Generating], true)) => Post::IMAGE_STATUS_GENERATING,
                default => Post::IMAGE_STATUS_FAILED,
            };
        }

        $videoStatus = $latestVideo?->status->value ?? 'not_started';

        if ($latestVideo?->status === GeneratedVideoStatus::Completed
            && ! filled($latestVideo->video_path)
            && ! filled($latestVideo->video_url)
        ) {
            $videoStatus = 'failed';
        }
        $activeTab = in_array($request->string('tab')->toString(), ['post', 'images', 'video'], true)
            ? $request->string('tab')->toString()
            : 'post';

        return Inertia::render('projects/show', [
            'project' => $project,
            'post' => $post,
            'activeTab' => $activeTab,
            'tabStatuses' => [
                'post' => $post instanceof Post ? $post->status->value : 'not_started',
                'images' => $imageStatus,
                'video' => $videoStatus,
            ],
            'imageProvider' => [
                'provider' => $aiSettings['ai_provider'],
                'configured' => $aiSettings['openai_api_key_configured'],
                'message' => $aiSettings['openai_api_key_configured']
                    ? 'OpenAI image generation is configured.'
                    : 'OpenAI image generation is unavailable until a super admin saves an API key.',
            ],
            'videoProvider' => [
                'provider' => $aiSettings['ai_provider'],
                'configured' => $aiSettings['openai_api_key_configured'],
                'message' => $aiSettings['openai_api_key_configured']
                    ? 'OpenAI video generation is configured.'
                    : 'OpenAI video generation is unavailable until a super admin saves an API key.',
            ],
            'options' => $this->options(),
        ]);
    }

    /**
     * @return array{channels: list<array{id: int, name: string, slug: string}>, target_platforms: list<string>, tones: list<string>, stages: list<array{value: string, label: string}>}
     */
    private function options(): array
    {
        $channels = array_values(Channel::query()
            ->where('status', Channel::STATUS_ACTIVE)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Channel $channel): array => [
                'id' => $channel->id,
                'name' => $channel->name,
                'slug' => $channel->slug,
            ])
            ->values()
            ->all());

        $targetPlatforms = array_map(
            fn (array $channel): string => $channel['name'],
            $channels,
        );

        if ($targetPlatforms === []) {
            $targetPlatforms = ['LinkedIn', 'Instagram', 'X', 'Facebook', 'TikTok', 'YouTube Shorts'];
            $channels = [];

            foreach ($targetPlatforms as $index => $name) {
                $channels[] = [
                    'id' => -($index + 1),
                    'name' => $name,
                    'slug' => str($name)->slug()->toString(),
                ];
            }
        }

        return [
            'channels' => $channels,
            'target_platforms' => $targetPlatforms,
            'tones' => ['Professional', 'Friendly', 'Direct', 'Premium', 'Educational'],
            'stages' => [
                ['value' => Project::STEP_PROJECT, 'label' => 'Not started'],
                ['value' => Project::STEP_GENERATE_POST, 'label' => 'Post'],
                ['value' => Project::STEP_GENERATE_IMAGES, 'label' => 'Images'],
                ['value' => Project::STEP_GENERATE_VIDEO, 'label' => 'Video'],
                ['value' => Project::STEP_DOWNLOADS, 'label' => 'Assets ready'],
                ['value' => Project::STEP_COMPLETED, 'label' => 'Completed'],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function projectListColumns(): array
    {
        return [
            'projects.id',
            'projects.workspace_id',
            'projects.user_id',
            'projects.name',
            'projects.description',
            'projects.target_platform',
            'projects.tone',
            'projects.status',
            'projects.current_step',
            'projects.created_at',
            'projects.updated_at',
            'projects.deleted_at',
        ];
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

    private function currentWorkspace(Request $request, WorkspaceProvisioner $workspaces): Workspace
    {
        $workspace = $request->attributes->get('currentWorkspace');

        return $workspace instanceof Workspace
            ? $workspace
            : $workspaces->ensureFor($request->user());
    }
}
