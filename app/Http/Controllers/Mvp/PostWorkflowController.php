<?php

namespace App\Http\Controllers\Mvp;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\Mvp\PostAiService;
use App\Services\Mvp\PostService;
use App\Services\Mvp\SceneGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostWorkflowController extends Controller
{
    public function __construct(
        private readonly PostService $postService,
        private readonly PostAiService $postAiService,
        private readonly SceneGenerationService $sceneGenerationService,
    ) {}

    public function index(Request $request): Response
    {
        $postId = $request->integer('post_id');

        $post = $request->user()->posts()
            ->when($postId > 0, fn ($query) => $query->whereKey($postId))
            ->with(['scenes' => fn ($query) => $query->orderBy('scene_order')])
            ->latest()
            ->first();

        return Inertia::render('create-post/index', [
            'post' => $post,
            'options' => [
                'target_platforms' => $this->postService::TARGET_PLATFORMS,
                'tones' => $this->postService::TONES,
                'content_types' => $this->postService::CONTENT_TYPES,
                'global_styles' => $this->postService::GLOBAL_STYLES,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'target_platform' => ['nullable', 'string', 'in:'.implode(',', $this->postService::TARGET_PLATFORMS)],
            'tone' => ['nullable', 'string', 'in:'.implode(',', $this->postService::TONES)],
            'content_type' => ['nullable', 'string', 'in:'.implode(',', $this->postService::CONTENT_TYPES)],
            'call_to_action' => ['nullable', 'string', 'max:255'],
            'global_style' => ['nullable', 'string', 'max:255'],
            'hashtags' => ['nullable', 'string', 'max:255'],
        ]);

        $this->postService->createDraft($request->user(), $validated);

        return to_route('app.projects.index')->with('toast', [
            'type' => 'success',
            'message' => 'Draft saved.',
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $this->postService->assertOwnedByUser($post, $request->user());

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'target_platform' => ['nullable', 'string', 'in:'.implode(',', $this->postService::TARGET_PLATFORMS)],
            'tone' => ['nullable', 'string', 'in:'.implode(',', $this->postService::TONES)],
            'content_type' => ['nullable', 'string', 'in:'.implode(',', $this->postService::CONTENT_TYPES)],
            'call_to_action' => ['nullable', 'string', 'max:255'],
            'global_style' => ['nullable', 'string', 'max:255'],
            'hashtags' => ['nullable', 'string', 'max:255'],
        ]);

        $this->postService->updateDraft($post, $validated);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Draft updated.',
        ]);
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        $this->postService->assertOwnedByUser($post, $request->user());

        $post->delete();

        return to_route('app.projects.index')->with('toast', [
            'type' => 'success',
            'message' => 'Post deleted.',
        ]);
    }

    public function improve(Request $request, Post $post): RedirectResponse
    {
        $this->postService->assertOwnedByUser($post, $request->user());

        $payload = $this->postAiService->improve($post);

        $post->fill([
            'improved_title' => $payload['improved_title'],
            'improved_body' => $payload['improved_body'],
            'call_to_action' => $payload['suggested_call_to_action'] !== '' ? $payload['suggested_call_to_action'] : $post->call_to_action,
            'hashtags' => $payload['suggested_hashtags'],
        ])->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Post improved with AI.',
        ]);
    }

    public function generateScenes(Request $request, Post $post): RedirectResponse
    {
        $this->postService->assertOwnedByUser($post, $request->user());

        if (trim((string) $post->body) === '') {
            return back()->withErrors([
                'body' => 'Post body is required before generating scenes.',
            ]);
        }

        $post->load('scenes');
        $this->sceneGenerationService->generate($post, $post->global_style);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Scene prompts generated.',
        ]);
    }
}
