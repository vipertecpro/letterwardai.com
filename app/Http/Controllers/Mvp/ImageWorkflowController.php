<?php

namespace App\Http\Controllers\Mvp;

use App\Http\Controllers\Controller;
use App\Models\GeneratedImage;
use App\Models\Post;
use App\Models\PostScene;
use App\Services\Mvp\ImageGenerationService;
use App\Services\Mvp\PostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImageWorkflowController extends Controller
{
    public function __construct(
        private readonly PostService $postService,
        private readonly ImageGenerationService $imageService,
    ) {}

    public function index(Request $request): Response
    {
        $postId = $request->integer('post_id');
        $post = $request->user()->posts()
            ->when($postId > 0, fn ($query) => $query->whereKey($postId))
            ->with([
                'scenes' => fn ($query) => $query->orderBy('scene_order'),
                'images',
                'videos',
            ])
            ->latest()
            ->first();

        return Inertia::render('generate-images/index', [
            'post' => $post,
            'images' => $post?->images()->latest()->get(),
        ]);
    }

    public function generate(Request $request, PostScene $postScene): RedirectResponse
    {
        $this->postService->assertOwnedByUser($postScene->post, $request->user());

        $this->imageService->generate($postScene);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Image generated for scene.',
        ]);
    }

    public function generateAll(Request $request, Post $post): RedirectResponse
    {
        $this->postService->assertOwnedByUser($post, $request->user());

        if (! $post->scenes()->exists()) {
            return back()->withErrors(['post' => 'Create scenes before generating images.']);
        }

        $this->imageService->generateAll($post);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Image generation started.',
        ]);
    }

    public function regenerateSelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'post_id' => ['required', 'integer', 'exists:posts,id'],
            'image_ids' => ['required', 'array', 'min:1'],
            'image_ids.*' => ['required', 'integer'],
        ]);

        $post = $request->user()->posts()
            ->whereKey($validated['post_id'])
            ->firstOrFail();

        $this->postService->assertOwnedByUser($post, $request->user());

        $images = GeneratedImage::query()
            ->where('post_id', $post->id)
            ->whereIn('id', $validated['image_ids'])
            ->get();

        $selectedIds = $images->pluck('id')->values()->all();

        if ($selectedIds === []) {
            return back()->withErrors(['image_ids' => 'Select at least one image to regenerate.']);
        }

        $imageScenes = $images->filter(static fn (GeneratedImage $image) => $image->post_scene_id !== null)
            ->pluck('post_scene_id')
            ->unique()
            ->values()
            ->map(fn (int $sceneId) => PostScene::find($sceneId))
            ->filter()
            ->all();

        foreach ($imageScenes as $scene) {
            if ($scene->post_id === $post->id) {
                $this->imageService->generate($scene, true);
            }
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Selected images regenerated.',
        ]);
    }
}
