<?php

use App\Enums\GeneratedImageStatus;
use App\Enums\GeneratedVideoStatus;
use App\Models\CompanyUsageRecord;
use App\Models\GeneratedImage;
use App\Models\GeneratedVideo;
use App\Models\Post;
use App\Models\PostScene;
use App\Models\Project;
use App\Models\User;
use App\Services\AI\AiAnswerProvider;
use App\Services\Mvp\ImageProviders\GeneratedImageResult;
use App\Services\Mvp\ImageProviders\ImageProvider;
use App\Services\Mvp\VideoProviders\GeneratedVideoResult;
use App\Services\Mvp\VideoProviders\VideoProvider;
use App\Services\Platform\PlatformSettingsService;
use App\Services\UsageTrackingService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config()->set('queue.default', 'sync');
});

test('authenticated users can view the projects index', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('app.projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/index')
            ->has('projects.data')
            ->where('tab', 'active')
            ->has('options.channels')
            ->has('options.target_platforms')
            ->has('options.tones'));
});

test('users can create a project in their current workspace', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('app.projects.store'), [
        'name' => 'Launch Campaign',
        'description' => 'Promote the product update across primary channels.',
        'target_platform' => 'LinkedIn',
        'tone' => 'Professional',
    ]);

    $project = Project::query()->firstOrFail();

    $response->assertRedirect(route('app.projects.show', $project));

    expect($project)
        ->workspace_id->toBe($user->workspaces()->firstOrFail()->id)
        ->user_id->toBe($user->id)
        ->name->toBe('Launch Campaign')
        ->target_platform->toBe('LinkedIn')
        ->tone->toBe('Professional')
        ->status->toBe(Project::STATUS_DRAFT)
        ->current_step->toBe(Project::STEP_PROJECT);
});

test('project creation respects the workspace project limit', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $workspace->forceFill(['max_projects' => 1])->save();

    Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();

    $this->actingAs($user)->post(route('app.projects.store'), [
        'name' => 'Over limit campaign',
        'description' => 'This should not be created.',
    ])->assertSessionHasErrors([
        'project' => 'Your workspace has reached the project limit for the current plan.',
    ]);

    expect($workspace->projects()->count())->toBe(1);
});

test('deleting a project moves it to the archive before permanent deletion', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['name' => 'Archive Candidate']);

    $this->actingAs($user)
        ->delete(route('app.projects.destroy', $project))
        ->assertRedirect(route('app.projects.index'));

    $archivedProject = Project::withTrashed()->findOrFail($project->id);

    expect($archivedProject)
        ->status->toBe(Project::STATUS_ARCHIVED)
        ->deleted_at->not->toBeNull();

    $this->actingAs($user)
        ->get(route('app.projects.index', ['tab' => 'archived']))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/index')
            ->where('tab', 'archived')
            ->has('projects.data', 1)
            ->where('projects.data.0.name', 'Archive Candidate'));
});

test('archived projects can be restored to the active workflow', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['status' => Project::STATUS_ARCHIVED]);

    $project->delete();

    $this->actingAs($user)
        ->patch(route('app.projects.restore', $project))
        ->assertRedirect(route('app.projects.show', $project));

    expect($project->fresh())
        ->status->toBe(Project::STATUS_DRAFT)
        ->deleted_at->toBeNull();
});

test('archived projects can be permanently deleted with generated asset files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['status' => Project::STATUS_ARCHIVED]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $image = GeneratedImage::factory()
        ->for($post)
        ->create(['image_path' => 'generated-images/posts/'.$post->id.'/archive.png']);
    $video = GeneratedVideo::factory()
        ->for($post)
        ->create([
            'video_path' => 'generated-videos/posts/'.$post->id.'/archive.mp4',
            'metadata' => ['reference_image_path' => 'generated-videos/posts/'.$post->id.'/reference.png'],
        ]);

    Storage::disk('public')->put($image->image_path, 'image-bytes');
    Storage::disk('public')->put($video->video_path, 'video-bytes');
    Storage::disk('public')->put($video->metadata['reference_image_path'], 'reference-bytes');

    $project->delete();

    $this->actingAs($user)
        ->delete(route('app.projects.force-destroy', $project))
        ->assertRedirect(route('app.projects.index'));

    expect(Project::withTrashed()->find($project->id))->toBeNull()
        ->and(Post::query()->find($post->id))->toBeNull()
        ->and(GeneratedImage::query()->find($image->id))->toBeNull()
        ->and(GeneratedVideo::query()->find($video->id))->toBeNull();

    Storage::disk('public')->assertMissing($image->image_path);
    Storage::disk('public')->assertMissing($video->video_path);
    Storage::disk('public')->assertMissing($video->metadata['reference_image_path']);
});

test('active projects cannot be permanently deleted before being archived', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();

    $this->actingAs($user)
        ->delete(route('app.projects.force-destroy', $project))
        ->assertNotFound();

    expect(Project::query()->find($project->id))->not->toBeNull();
});

test('project show page renders the persisted three tab workflow state', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['name' => 'Founder Post']);

    $this->actingAs($user)
        ->get(route('app.projects.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/show')
            ->where('project.name', 'Founder Post')
            ->where('activeTab', 'post')
            ->where('tabStatuses.post', 'not_started')
            ->where('tabStatuses.images', 'not_started')
            ->where('tabStatuses.video', 'not_started'));
});

test('users can generate a post for a project', function () {
    $this->app->instance(AiAnswerProvider::class, new class implements AiAnswerProvider
    {
        public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
        {
            return json_encode([
                'title' => 'Launch the smarter workflow',
                'improved_body' => "A cleaner launch workflow starts with a clear idea.\n\nTurn it into a focused post, then move into assets.",
                'hashtags' => ['#launch', '#workflow'],
            ], JSON_THROW_ON_ERROR);
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_PROJECT]);

    $response = $this->actingAs($user)
        ->post(route('app.projects.post.generate', $project), [
            'raw_idea' => 'Announce a better way to turn campaign ideas into assets.',
            'target_platform' => 'LinkedIn',
            'tone' => 'Professional',
            'call_to_action' => 'Start your next campaign today.',
        ]);

    $response->assertRedirect(route('app.projects.show', $project));

    $post = Post::query()->firstOrFail();

    expect($post)
        ->project_id->toBe($project->id)
        ->user_id->toBe($user->id)
        ->title->toBe('Launch the smarter workflow')
        ->improved_body->toContain('cleaner launch workflow')
        ->target_platform->toBe('LinkedIn')
        ->tone->toBe('Professional')
        ->call_to_action->toBe('Start your next campaign today.')
        ->hashtags->toBe(['#launch', '#workflow'])
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_IMAGES);

    $usageRecord = CompanyUsageRecord::query()
        ->where('type', UsageTrackingService::AI_CREDITS_USED)
        ->firstOrFail();

    expect($usageRecord)
        ->workspace_id->toBe($workspace->id)
        ->user_id->toBe($user->id)
        ->quantity->toBe(UsageTrackingService::POST_GENERATION_CREDITS)
        ->and($usageRecord->metadata['action'])->toBe(UsageTrackingService::CREDIT_ACTION_POST_GENERATION);
});

test('post generation fails cleanly when Creative Credits are insufficient', function () {
    $provider = new class implements AiAnswerProvider
    {
        public bool $called = false;

        public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
        {
            $this->called = true;

            return '{}';
        }
    };

    $this->app->instance(AiAnswerProvider::class, $provider);

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $workspace->forceFill(['monthly_ai_credits' => 0])->save();
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_PROJECT]);

    $this->actingAs($user)
        ->post(route('app.projects.post.generate', $project), [
            'raw_idea' => 'Announce a better way to turn campaign ideas into assets.',
        ])
        ->assertSessionHasErrors([
            'credits' => 'You do not have enough Creative Credits remaining for this action.',
        ]);

    expect($provider->called)->toBeFalse()
        ->and(Post::query()->count())->toBe(0)
        ->and(CompanyUsageRecord::query()->where('type', UsageTrackingService::AI_CREDITS_USED)->count())->toBe(0);
});

test('provider failures return a clean validation error when generating posts', function () {
    $this->app->instance(AiAnswerProvider::class, new class implements AiAnswerProvider
    {
        public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
        {
            throw new RuntimeException('OpenAI API key is not configured.');
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();

    $this->actingAs($user)
        ->post(route('app.projects.post.generate', $project), [
            'raw_idea' => 'Write about a product launch.',
        ])
        ->assertRedirect(route('app.projects.show', $project));

    $post = Post::query()->firstOrFail();

    expect($post->status->value)->toBe('failed')
        ->and($post->error_message)->toContain('AI post generation is unavailable')
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_POST);
});

test('project show includes the generated post for editing', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create([
            'title' => 'Editable Post',
            'improved_body' => 'The generated body.',
            'hashtags' => ['#edit'],
        ]);

    $this->actingAs($user)
        ->get(route('app.projects.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/show')
            ->where('post.id', $post->id)
            ->where('post.title', 'Editable Post')
            ->where('post.hashtags.0', '#edit'));
});

test('project show includes scenes, images, videos, and provider state', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create(['title' => 'Visual Post']);
    $scene = PostScene::factory()
        ->for($post)
        ->create(['title' => 'Opening visual']);
    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_url' => 'https://example.com/image.png',
            'is_selected' => true,
            'status' => GeneratedImageStatus::Completed,
        ]);
    $video = GeneratedVideo::factory()
        ->for($post)
        ->create([
            'video_url' => 'https://example.com/video.mp4',
            'status' => GeneratedVideoStatus::Completed,
        ]);

    $this->actingAs($user)
        ->get(route('app.projects.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/show')
            ->where('post.id', $post->id)
            ->where('post.scenes.0.title', 'Opening visual')
            ->where('post.images.0.id', $image->id)
            ->where('post.images.0.is_selected', true)
            ->where('post.videos.0.id', $video->id)
            ->where('imageProvider.provider', 'openai')
            ->where('imageProvider.configured', false)
            ->where('videoProvider.provider', 'openai')
            ->where('videoProvider.configured', false));
});

test('users can edit and save a generated post', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_IMAGES]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();

    $this->actingAs($user)
        ->patch(route('app.posts.update', $post), [
            'title' => 'Updated title',
            'improved_body' => 'Updated body ready for approval.',
            'hashtags' => '#updated, #letterward',
            'call_to_action' => 'Create the next asset.',
        ])
        ->assertRedirect();

    $post->refresh();

    expect($post)
        ->title->toBe('Updated title')
        ->improved_title->toBe('Updated title')
        ->improved_body->toBe('Updated body ready for approval.')
        ->hashtags->toBe(['#updated', '#letterward'])
        ->call_to_action->toBe('Create the next asset.');
});

test('users can generate scenes from a saved post', function () {
    $this->app->instance(AiAnswerProvider::class, new class implements AiAnswerProvider
    {
        public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
        {
            return json_encode([
                'scenes' => [
                    [
                        'title' => 'Hook',
                        'description' => 'Show the core problem.',
                        'image_prompt' => 'A polished desk scene with a focused founder reviewing campaign notes.',
                        'on_screen_text' => 'Start with clarity',
                        'caption' => 'Clarify the idea first.',
                        'visual_style' => 'Clean corporate',
                    ],
                    [
                        'title' => 'Workflow',
                        'description' => 'Show the content moving forward.',
                        'image_prompt' => 'A modern content workflow board with post and image cards.',
                        'on_screen_text' => 'Move faster',
                        'caption' => 'Build from one source.',
                        'visual_style' => 'Clean corporate',
                    ],
                    [
                        'title' => 'Result',
                        'description' => 'Show generated assets ready for publishing.',
                        'image_prompt' => 'A refined social media image grid prepared for launch.',
                        'on_screen_text' => 'Ready to publish',
                        'caption' => 'Turn posts into assets.',
                        'visual_style' => 'Clean corporate',
                    ],
                ],
            ], JSON_THROW_ON_ERROR);
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create(['improved_body' => 'A saved post about moving from idea to assets.']);

    $this->actingAs($user)
        ->post(route('app.posts.scenes.generate', $post))
        ->assertRedirect();

    expect($post->scenes()->count())->toBe(3)
        ->and($post->scenes()->first()?->title)->toBe('Hook')
        ->and($post->scenes()->first()?->image_prompt)->toBe('A polished desk scene with a focused founder reviewing campaign notes.');
});

test('scene generation accepts provider scene schema', function () {
    $this->app->instance(AiAnswerProvider::class, new class implements AiAnswerProvider
    {
        public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
        {
            return json_encode([
                'scenes' => [
                    [
                        'scene_title' => 'Opening hook',
                        'scene_description' => 'Show the offer clearly.',
                        'image_generation_prompt' => 'A premium campaign hero image on a clean desk.',
                        'suggested_on_screen_text' => 'Launch ready',
                        'suggested_caption' => 'Start with the message.',
                        'visual_style' => 'Minimal editorial',
                    ],
                    [
                        'scene_title' => 'Workflow',
                        'scene_description' => 'Show assets being prepared.',
                        'image_generation_prompt' => 'A refined board with post, image, and video cards.',
                        'suggested_on_screen_text' => 'Build assets',
                        'suggested_caption' => 'Move from copy to visuals.',
                        'visual_style' => 'Minimal editorial',
                    ],
                    [
                        'scene_title' => 'Delivery',
                        'scene_description' => 'Show final assets ready.',
                        'image_generation_prompt' => 'A clean asset delivery view with image and video previews.',
                        'suggested_on_screen_text' => 'Ready to download',
                        'suggested_caption' => 'Ship the campaign.',
                        'visual_style' => 'Minimal editorial',
                    ],
                ],
            ], JSON_THROW_ON_ERROR);
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create(['improved_body' => 'A saved post about shipping a campaign.']);

    $this->actingAs($user)
        ->post(route('app.posts.scenes.generate', $post))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $scene = $post->scenes()->orderBy('scene_order')->firstOrFail();

    expect($post->scenes()->count())->toBe(3)
        ->and($scene->title)->toBe('Opening hook')
        ->and($scene->description)->toBe('Show the offer clearly.')
        ->and($scene->image_prompt)->toBe('A premium campaign hero image on a clean desk.')
        ->and($scene->on_screen_text)->toBe('Launch ready')
        ->and($scene->caption)->toBe('Start with the message.')
        ->and($scene->visual_style)->toBe('Minimal editorial');
});

test('scene generation rejects malformed json', function () {
    $this->app->instance(AiAnswerProvider::class, new class implements AiAnswerProvider
    {
        public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
        {
            return 'not-json';
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();

    $this->actingAs($user)
        ->post(route('app.posts.scenes.generate', $post))
        ->assertSessionHasErrors('post');

    expect($post->scenes()->count())->toBe(0);
});

test('scene generation rejects payloads without a scenes array', function () {
    $this->app->instance(AiAnswerProvider::class, new class implements AiAnswerProvider
    {
        public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
        {
            return json_encode([
                'items' => [
                    ['title' => 'Not in scenes', 'image_prompt' => 'This should not be accepted.'],
                ],
            ], JSON_THROW_ON_ERROR);
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();

    $this->actingAs($user)
        ->post(route('app.posts.scenes.generate', $post))
        ->assertSessionHasErrors('post');

    expect($post->scenes()->count())->toBe(0);
});

test('scene generation accepts partial optional scene data', function () {
    $this->app->instance(AiAnswerProvider::class, new class implements AiAnswerProvider
    {
        public function answer(string $systemPrompt, string $userPrompt, array $options = []): string
        {
            return json_encode([
                'scenes' => [
                    [
                        'title' => 'Hook',
                        'image_prompt' => 'A clean opening image for the campaign.',
                    ],
                    [
                        'scene_title' => 'Proof',
                        'image_generation_prompt' => 'A customer success visual with simple charts.',
                    ],
                    [
                        'title' => 'Delivery',
                        'description' => 'Show completed assets.',
                        'image_prompt' => 'A final asset export screen.',
                        'visual_style' => 'Premium monochrome',
                    ],
                ],
            ], JSON_THROW_ON_ERROR);
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();

    $this->actingAs($user)
        ->post(route('app.posts.scenes.generate', $post))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $scenes = $post->scenes()->orderBy('scene_order')->get();

    expect($scenes)->toHaveCount(3)
        ->and($scenes[0]->description)->toBeNull()
        ->and($scenes[0]->visual_style)->toBe('Minimal editorial')
        ->and($scenes[1]->title)->toBe('Proof')
        ->and($scenes[1]->image_prompt)->toBe('A customer success visual with simple charts.')
        ->and($scenes[2]->visual_style)->toBe('Premium monochrome');
});

test('image generation saves unavailable status when provider settings are missing', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_IMAGES]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    PostScene::factory()
        ->for($post)
        ->create(['scene_order' => 1]);

    $this->actingAs($user)
        ->post(route('app.posts.images.generate', $post))
        ->assertRedirect();

    $image = GeneratedImage::query()->firstOrFail();

    expect($image->status)->toBe(GeneratedImageStatus::Unavailable)
        ->and($image->error_message)->toContain('API key')
        ->and($post->fresh()->image_status)->toBe(Post::IMAGE_STATUS_FAILED)
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_IMAGES);
});

test('image generation stores provider images and advances the project step', function () {
    Storage::fake('public');

    $provider = new class implements ImageProvider
    {
        public string $prompt = '';

        public function generate(string $prompt, array $options = []): GeneratedImageResult
        {
            $this->prompt = $prompt;

            return new GeneratedImageResult(
                base64Image: base64_encode('fake-image-bytes'),
                metadata: ['provider' => 'test'],
            );
        }
    };

    $this->app->instance(ImageProvider::class, $provider);

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_IMAGES]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    PostScene::factory()
        ->for($post)
        ->create([
            'scene_order' => 1,
            'image_prompt' => 'Create a clean campaign visual.',
        ]);

    $this->actingAs($user)
        ->post(route('app.posts.images.generate', $post))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $image = GeneratedImage::query()->firstOrFail();

    expect($image->status)->toBe(GeneratedImageStatus::Completed)
        ->and($image->image_path)->not->toBeNull()
        ->and($image->image_url)->not->toBeNull()
        ->and($provider->prompt)->toContain('Create a clean campaign visual.')
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_VIDEO);

    $usageRecord = CompanyUsageRecord::query()
        ->where('type', UsageTrackingService::AI_CREDITS_USED)
        ->firstOrFail();

    expect($usageRecord)
        ->quantity->toBe(UsageTrackingService::IMAGE_GENERATION_CREDITS)
        ->and($usageRecord->metadata['action'])->toBe(UsageTrackingService::CREDIT_ACTION_IMAGE_GENERATION);

    Storage::disk('public')->assertExists($image->image_path);
});

test('image generation fails cleanly when Creative Credits are insufficient', function () {
    $provider = new class implements ImageProvider
    {
        public bool $called = false;

        public function generate(string $prompt, array $options = []): GeneratedImageResult
        {
            $this->called = true;

            return new GeneratedImageResult(base64Image: base64_encode('fake-image-bytes'));
        }
    };

    $this->app->instance(ImageProvider::class, $provider);

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $workspace->forceFill(['monthly_ai_credits' => 0])->save();
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_IMAGES]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    PostScene::factory()
        ->for($post)
        ->create(['scene_order' => 1]);

    $this->actingAs($user)
        ->post(route('app.posts.images.generate', $post))
        ->assertSessionHasErrors([
            'images' => 'You do not have enough Creative Credits remaining for this action.',
        ]);

    expect($provider->called)->toBeFalse()
        ->and(GeneratedImage::query()->count())->toBe(0)
        ->and(CompanyUsageRecord::query()->where('type', UsageTrackingService::AI_CREDITS_USED)->count())->toBe(0);
});

test('openai image generation stores returned image bytes', function () {
    Storage::fake('public');
    Http::preventStrayRequests();

    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_base_url' => 'https://api.openai.test',
        'openai_api_key' => 'sk-test-image',
        'ai_image_model' => 'gpt-image-1',
    ]);

    Http::fake([
        'https://api.openai.test/v1/images/generations' => Http::response([
            'data' => [
                [
                    'b64_json' => base64_encode('real-provider-image-bytes'),
                    'revised_prompt' => 'A revised campaign image prompt.',
                ],
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_IMAGES]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    PostScene::factory()
        ->for($post)
        ->create([
            'scene_order' => 1,
            'image_prompt' => 'Create a real launch visual.',
        ]);

    $this->actingAs($user)
        ->post(route('app.posts.images.generate', $post))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $image = GeneratedImage::query()->firstOrFail();

    expect($image->status)->toBe(GeneratedImageStatus::Completed)
        ->and($image->image_path)->not->toBeNull()
        ->and($image->image_url)->not->toBeNull()
        ->and(Storage::disk('public')->get($image->image_path))->toBe('real-provider-image-bytes')
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_VIDEO);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.openai.test/v1/images/generations'
        && $request->hasHeader('Authorization', 'Bearer sk-test-image')
        && $request['model'] === 'gpt-image-1'
        && $request['output_format'] === 'png'
        && ! isset($request['response_format']));
});

test('users can regenerate one generated image', function () {
    Storage::fake('public');

    $this->app->instance(ImageProvider::class, new class implements ImageProvider
    {
        public function generate(string $prompt, array $options = []): GeneratedImageResult
        {
            return new GeneratedImageResult(
                base64Image: base64_encode('regenerated-image-bytes'),
                metadata: ['provider' => 'test'],
            );
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create(['status' => GeneratedImageStatus::Completed]);

    $this->actingAs($user)
        ->post(route('app.images.regenerate', $image))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($image->fresh()->status)->toBe(GeneratedImageStatus::Completed)
        ->and($image->fresh()->image_path)->not->toBeNull();
});

test('users can select generated images for the video draft step', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create(['is_selected' => false]);

    $this->actingAs($user)
        ->patch(route('app.images.selection.update', $image), [
            'is_selected' => true,
        ])
        ->assertRedirect();

    expect($image->fresh()->is_selected)->toBeTrue();
});

test('users can download completed generated image files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_DOWNLOADS]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $scene = PostScene::factory()
        ->for($post)
        ->create();

    Storage::disk('public')->put('generated-images/posts/'.$post->id.'/hero.png', 'image-bytes');

    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_path' => 'generated-images/posts/'.$post->id.'/hero.png',
            'status' => GeneratedImageStatus::Completed,
        ]);

    $this->actingAs($user)
        ->get(route('app.images.download', $image))
        ->assertOk()
        ->assertDownload('letterward-image-'.$image->id.'.png');

    expect($project->fresh()->current_step)->toBe(Project::STEP_COMPLETED);
});

test('project show marks the workflow completed when downloadable assets exist', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_DOWNLOADS]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $scene = PostScene::factory()
        ->for($post)
        ->create();

    Storage::disk('public')->put('generated-images/posts/'.$post->id.'/ready.png', 'image-bytes');

    GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_path' => 'generated-images/posts/'.$post->id.'/ready.png',
            'status' => GeneratedImageStatus::Completed,
        ]);

    $this->actingAs($user)
        ->get(route('app.projects.show', $project))
        ->assertOk();

    expect($project->fresh()->current_step)->toBe(Project::STEP_COMPLETED);
});

test('image downloads return a clean error when the file is missing', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_DOWNLOADS]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_path' => 'generated-images/missing.png',
            'status' => GeneratedImageStatus::Completed,
        ]);

    $this->actingAs($user)
        ->from(route('app.projects.show', $project))
        ->get(route('app.images.download', $image))
        ->assertRedirect(route('app.projects.show', $project))
        ->assertSessionHasErrors('downloads');

    expect($project->fresh()->current_step)->toBe(Project::STEP_DOWNLOADS);
});

test('video generation requires a selected completed image', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_VIDEO]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'is_selected' => false,
            'status' => GeneratedImageStatus::Completed,
        ]);

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertRedirect();

    expect(GeneratedVideo::query()->count())->toBe(0)
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_VIDEO);
});

test('video generation saves unavailable status when provider settings are missing', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_VIDEO]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_url' => 'https://example.com/image.png',
            'is_selected' => true,
            'status' => GeneratedImageStatus::Completed,
        ]);

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertRedirect();

    $video = GeneratedVideo::query()->firstOrFail();

    expect($video->status)->toBe(GeneratedVideoStatus::Unavailable)
        ->and($video->error_message)->toContain('API key')
        ->and($video->metadata['selected_image_ids'])->toBe([$image->id])
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_VIDEO);
});

test('video generation fails cleanly when Creative Credits are insufficient', function () {
    $provider = new class implements VideoProvider
    {
        public bool $called = false;

        public function generate(string $prompt, array $references = [], array $options = []): GeneratedVideoResult
        {
            $this->called = true;

            return new GeneratedVideoResult(
                providerVideoId: 'video_test_123',
                status: 'queued',
            );
        }

        public function retrieve(string $providerVideoId): GeneratedVideoResult
        {
            return new GeneratedVideoResult(providerVideoId: $providerVideoId, status: 'queued');
        }

        public function downloadContent(string $providerVideoId): string
        {
            return 'video-bytes';
        }
    };

    $this->app->instance(VideoProvider::class, $provider);

    ['user' => $user, 'project' => $project] = projectWithSelectedVideoImage();
    $project->workspace->forceFill(['monthly_ai_credits' => 0])->save();

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertSessionHasErrors([
            'video' => 'You do not have enough Creative Credits remaining for this action.',
        ]);

    expect($provider->called)->toBeFalse()
        ->and(GeneratedVideo::query()->count())->toBe(0)
        ->and(CompanyUsageRecord::query()->where('type', UsageTrackingService::AI_CREDITS_USED)->count())->toBe(0);
});

test('video generation stores processing state without advancing before final content is ready', function () {
    $this->app->instance(VideoProvider::class, new class implements VideoProvider
    {
        public function generate(string $prompt, array $references = [], array $options = []): GeneratedVideoResult
        {
            return new GeneratedVideoResult(
                providerVideoId: 'video_test_123',
                status: 'queued',
                videoUrl: null,
                metadata: [
                    'provider' => 'test',
                    'reference_count' => count($references),
                ],
            );
        }

        public function retrieve(string $providerVideoId): GeneratedVideoResult
        {
            return new GeneratedVideoResult(
                providerVideoId: $providerVideoId,
                status: 'queued',
            );
        }

        public function downloadContent(string $providerVideoId): string
        {
            return 'video-bytes';
        }
    });

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_VIDEO]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create([
            'title' => 'Campaign video',
            'improved_body' => 'Turn the campaign into a short video.',
        ]);
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_url' => 'https://example.com/image.png',
            'is_selected' => true,
            'status' => GeneratedImageStatus::Completed,
        ]);

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $video = GeneratedVideo::query()->firstOrFail();

    expect($video->status)->toBe(GeneratedVideoStatus::Queued)
        ->and($video->metadata['provider'])->toBe('test')
        ->and($video->metadata['provider_video_id'])->toBe('video_test_123')
        ->and($video->metadata['selected_image_ids'])->toBe([$image->id])
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_VIDEO);

    $usageRecord = CompanyUsageRecord::query()
        ->where('type', UsageTrackingService::AI_CREDITS_USED)
        ->firstOrFail();

    expect($usageRecord)
        ->quantity->toBe(UsageTrackingService::VIDEO_GENERATION_CREDITS)
        ->and($usageRecord->metadata['action'])->toBe(UsageTrackingService::CREDIT_ACTION_VIDEO_GENERATION);
});

test('openai video refresh downloads completed provider content and advances the project step', function () {
    Storage::fake('public');
    Http::preventStrayRequests();

    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_base_url' => 'https://api.openai.test',
        'openai_api_key' => 'sk-test-video',
    ]);

    Http::fake([
        'https://api.openai.test/v1/videos' => Http::response([
            'id' => 'video_real_123',
            'status' => 'queued',
        ]),
        'https://api.openai.test/v1/videos/video_real_123' => Http::response([
            'id' => 'video_real_123',
            'status' => 'completed',
        ]),
        'https://api.openai.test/v1/videos/video_real_123/content' => Http::response('video-bytes', 200, [
            'Content-Type' => 'video/mp4',
        ]),
    ]);

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_VIDEO]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create([
            'title' => 'Campaign video',
            'improved_body' => 'Turn the campaign into a short video.',
        ]);
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_url' => 'https://example.com/image.png',
            'is_selected' => true,
            'status' => GeneratedImageStatus::Completed,
        ]);

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $video = GeneratedVideo::query()->firstOrFail();

    expect($video->status)->toBe(GeneratedVideoStatus::Queued)
        ->and($video->metadata['provider_video_id'])->toBe('video_real_123')
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_VIDEO);

    $this->actingAs($user)
        ->post(route('app.videos.refresh', $video))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $video->refresh();

    expect($video->status)->toBe(GeneratedVideoStatus::Completed)
        ->and($video->video_path)->not->toBeNull()
        ->and($video->video_url)->not->toBeNull()
        ->and(Storage::disk('public')->get($video->video_path))->toBe('video-bytes')
        ->and($project->fresh()->current_step)->toBe(Project::STEP_DOWNLOADS);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.openai.test/v1/videos'
        && $request->hasHeader('Authorization', 'Bearer sk-test-video')
        && $request['model'] === 'sora-2'
        && $request['seconds'] === '4'
        && $request['size'] === '720x1280'
        && $request['input_reference']['image_url'] === 'https://example.com/image.png'
        && ! isset($request['user']));
});

test('openai video generation prepares selected image references for the configured video size', function () {
    config()->set('filesystems.disks.public.url', 'https://letterwardai.test/storage');
    config()->set('app.url', 'https://stale-app-url.test');
    Storage::fake('public');
    Http::preventStrayRequests();

    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_base_url' => 'https://api.openai.test',
        'openai_api_key' => 'sk-test-video',
    ]);

    Http::fake([
        'https://api.openai.test/v1/videos' => Http::response([
            'id' => 'video_prepared_123',
            'status' => 'queued',
        ]),
    ]);

    ['user' => $user, 'project' => $project, 'image' => $image] = projectWithSelectedVideoImage([
        'image_path' => 'generated-images/posts/1/original.png',
        'image_url' => 'https://letterwardai.vipertecpro.com/storage/generated-images/posts/1/original.png',
    ]);

    Storage::disk('public')->put($image->image_path, squarePngBytes());

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $video = GeneratedVideo::query()->firstOrFail();
    $preparedPath = $video->metadata['reference_image_path'];

    expect($video->status)->toBe(GeneratedVideoStatus::Queued)
        ->and($preparedPath)->toStartWith('generated-videos/references/posts/')
        ->and($video->metadata['reference_image_url'])->toBe('https://letterwardai.vipertecpro.com/storage/'.$preparedPath)
        ->and($video->metadata['original_reference_image_url'])->toBe('https://letterwardai.vipertecpro.com/storage/generated-images/posts/1/original.png')
        ->and(Storage::disk('public')->exists($preparedPath))->toBeTrue();

    $preparedSize = getimagesizefromstring(Storage::disk('public')->get($preparedPath));

    expect($preparedSize[0])->toBe(720)
        ->and($preparedSize[1])->toBe(1280);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.openai.test/v1/videos'
        && $request['input_reference']['image_url'] === 'https://letterwardai.vipertecpro.com/storage/'.$preparedPath
        && ! isset($request['user']));
});

test('openai video generation rejects non https image urls before calling provider', function () {
    Http::preventStrayRequests();

    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_base_url' => 'https://api.openai.test',
        'openai_api_key' => 'sk-test-video',
    ]);

    ['user' => $user, 'project' => $project] = projectWithSelectedVideoImage([
        'image_url' => 'http://example.com/image.png',
    ]);

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertRedirect();

    $video = GeneratedVideo::query()->firstOrFail();

    expect($video->status)->toBe(GeneratedVideoStatus::Failed)
        ->and($video->error_message)->toContain('public HTTPS URL')
        ->and($video->metadata['provider_error_type'])->toBe('invalid_image_url');

    Http::assertSentCount(0);
});

test('openai video generation stores sanitized provider errors from rejected requests', function () {
    Http::preventStrayRequests();

    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_base_url' => 'https://api.openai.test',
        'openai_api_key' => 'sk-test-video',
    ]);

    Http::fake([
        'https://api.openai.test/v1/videos' => Http::response([
            'error' => [
                'code' => 'invalid_image',
                'message' => 'Provider could not download image from sk_live_should_not_leak.',
                'api_key' => 'sk_live_secret',
            ],
        ], 400),
    ]);

    ['user' => $user, 'project' => $project] = projectWithSelectedVideoImage([
        'image_url' => 'https://example.com/image.png',
    ]);

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertRedirect();

    $video = GeneratedVideo::query()->firstOrFail();
    $metadata = json_encode($video->metadata);

    expect($video->status)->toBe(GeneratedVideoStatus::Failed)
        ->and($video->error_message)->toBe('Video generation failed because the provider could not access the selected image.')
        ->and($video->metadata['provider_http_status'])->toBe(400)
        ->and($video->metadata['reference_image_url'])->toBe('https://example.com/image.png')
        ->and($video->metadata['provider_error_message'])->toContain('sk_live_[redacted]')
        ->and($video->metadata['provider_error']['error']['api_key'])->toBe('[redacted]')
        ->and($metadata)->not->toContain('sk_live_should_not_leak')
        ->and($metadata)->not->toContain('sk_live_secret');
});

test('openai video refresh stores a clear error when final content download fails', function () {
    Http::preventStrayRequests();

    app(PlatformSettingsService::class)->updateAiSettings([
        'ai_provider' => 'openai',
        'openai_base_url' => 'https://api.openai.test',
        'openai_api_key' => 'sk-test-video',
    ]);

    Http::fake([
        'https://api.openai.test/v1/videos/video_download_123' => Http::response([
            'id' => 'video_download_123',
            'status' => 'completed',
        ]),
        'https://api.openai.test/v1/videos/video_download_123/content' => Http::response([
            'error' => [
                'message' => 'The rendered MP4 is no longer available.',
            ],
        ], 404),
    ]);

    ['user' => $user, 'project' => $project] = projectWithSelectedVideoImage([
        'image_url' => 'https://example.com/image.png',
    ]);
    $video = GeneratedVideo::factory()
        ->for($project->latestPost()->firstOrFail())
        ->create([
            'status' => GeneratedVideoStatus::Queued,
            'metadata' => [
                'provider_video_id' => 'video_download_123',
            ],
        ]);

    $this->actingAs($user)
        ->post(route('app.videos.refresh', $video))
        ->assertRedirect()
        ->assertSessionHasErrors('video');

    $video->refresh();

    expect($video->status)->toBe(GeneratedVideoStatus::Failed)
        ->and($video->error_message)->toBe('Video refresh failed because the final MP4 could not be downloaded from the provider.')
        ->and($video->video_path)->toBeNull()
        ->and($video->metadata['provider_error_type'])->toBe('video_download_failed')
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_VIDEO);
});

test('users cannot generate videos for projects outside their workspace', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    app(WorkspaceProvisioner::class)->ensureFor($user);
    $otherWorkspace = app(WorkspaceProvisioner::class)->ensureFor($otherUser);
    $project = Project::factory()
        ->for($otherWorkspace)
        ->for($otherUser)
        ->create();

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project))
        ->assertForbidden();

    expect(GeneratedVideo::query()->count())->toBe(0);
});

test('users can download completed generated video files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_DOWNLOADS]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();

    Storage::disk('public')->put('generated-videos/posts/'.$post->id.'/launch.mp4', 'video-bytes');

    $video = GeneratedVideo::factory()
        ->for($post)
        ->create([
            'video_path' => 'generated-videos/posts/'.$post->id.'/launch.mp4',
            'status' => GeneratedVideoStatus::Completed,
        ]);

    $this->actingAs($user)
        ->get(route('app.videos.download', $video))
        ->assertOk()
        ->assertDownload('letterward-video-'.$video->id.'.mp4');

    expect($project->fresh()->current_step)->toBe(Project::STEP_COMPLETED);
});

test('video downloads return a clean pending message before final content is available', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_DOWNLOADS]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create();
    $video = GeneratedVideo::factory()
        ->for($post)
        ->create([
            'video_path' => null,
            'status' => GeneratedVideoStatus::Queued,
            'metadata' => [
                'provider_video_id' => 'video_test_queued',
                'provider_status' => 'queued',
            ],
        ]);

    $this->actingAs($user)
        ->from(route('app.projects.show', $project))
        ->get(route('app.videos.download', $video))
        ->assertRedirect(route('app.projects.show', $project))
        ->assertSessionHasErrors([
            'downloads' => 'Video generation is still processing.',
        ]);

    expect($project->fresh()->current_step)->toBe(Project::STEP_DOWNLOADS);
});

test('users cannot download assets outside their current workspace', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    app(WorkspaceProvisioner::class)->ensureFor($user);
    $otherWorkspace = app(WorkspaceProvisioner::class)->ensureFor($otherUser);
    $project = Project::factory()
        ->for($otherWorkspace)
        ->for($otherUser)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($otherUser)
        ->create();
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_path' => 'generated-images/hidden.png',
            'status' => GeneratedImageStatus::Completed,
        ]);

    $this->actingAs($user)
        ->get(route('app.images.download', $image))
        ->assertNotFound();
});

test('users cannot generate images for posts outside their workspace', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    app(WorkspaceProvisioner::class)->ensureFor($user);
    $otherWorkspace = app(WorkspaceProvisioner::class)->ensureFor($otherUser);
    $project = Project::factory()
        ->for($otherWorkspace)
        ->for($otherUser)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($otherUser)
        ->create();
    PostScene::factory()
        ->for($post)
        ->create();

    $this->actingAs($user)
        ->post(route('app.posts.images.generate', $post))
        ->assertForbidden();

    expect(GeneratedImage::query()->count())->toBe(0);
});

test('users cannot generate posts for projects outside their workspace', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    app(WorkspaceProvisioner::class)->ensureFor($user);
    $otherWorkspace = app(WorkspaceProvisioner::class)->ensureFor($otherUser);
    $project = Project::factory()
        ->for($otherWorkspace)
        ->for($otherUser)
        ->create();

    $this->actingAs($user)
        ->post(route('app.projects.post.generate', $project), [
            'raw_idea' => 'Write this anyway.',
        ])
        ->assertForbidden();

    expect(Post::query()->count())->toBe(0);
});

test('users cannot update posts outside their workspace', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    app(WorkspaceProvisioner::class)->ensureFor($user);
    $otherWorkspace = app(WorkspaceProvisioner::class)->ensureFor($otherUser);
    $project = Project::factory()
        ->for($otherWorkspace)
        ->for($otherUser)
        ->create();
    $post = Post::factory()
        ->for($project)
        ->for($otherUser)
        ->create(['title' => 'Protected']);

    $this->actingAs($user)
        ->patch(route('app.posts.update', $post), [
            'title' => 'Changed',
            'improved_body' => 'Changed body.',
        ])
        ->assertForbidden();

    expect($post->fresh()->title)->toBe('Protected');
});

test('projects are scoped to the current workspace', function () {
    $visibleUser = User::factory()->create();
    $hiddenUser = User::factory()->create();

    $visibleWorkspace = app(WorkspaceProvisioner::class)->ensureFor($visibleUser);
    $hiddenWorkspace = app(WorkspaceProvisioner::class)->ensureFor($hiddenUser);

    Project::factory()
        ->for($visibleWorkspace)
        ->for($visibleUser)
        ->create(['name' => 'Visible Project']);

    Project::factory()
        ->for($hiddenWorkspace)
        ->for($hiddenUser)
        ->create(['name' => 'Hidden Project']);

    $this->actingAs($visibleUser)
        ->get(route('app.projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/index')
            ->has('projects.data', 1)
            ->where('projects.data.0.name', 'Visible Project'));
});

test('workspace members can view projects in their workspace', function () {
    $owner = User::factory()->companyAdmin()->create();
    $member = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($owner);
    $workspace->users()->attach($member->id, ['role' => User::ROLE_TEAM_MEMBER]);

    $project = Project::factory()
        ->for($workspace)
        ->for($owner)
        ->create();

    $this->actingAs($member)
        ->get(route('app.projects.show', $project))
        ->assertOk();
});

test('users cannot view projects outside their workspace', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    app(WorkspaceProvisioner::class)->ensureFor($user);
    $otherWorkspace = app(WorkspaceProvisioner::class)->ensureFor($otherUser);

    $project = Project::factory()
        ->for($otherWorkspace)
        ->for($otherUser)
        ->create();

    $this->actingAs($user)
        ->get(route('app.projects.show', $project))
        ->assertNotFound();
});

test('super admins cannot access company project routes', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get(route('app.projects.index'))
        ->assertForbidden();
});

test('old create post routes redirect to projects', function (string $route, string $method, array $parameters = []) {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->{$method}(route($route, $parameters));

    $response->assertRedirect(route('app.projects.index'));
})->with([
    'index' => ['app.create-post.index', 'get'],
    'store' => ['app.create-post.store', 'post'],
    'update' => ['app.create-post.update', 'patch', ['post' => 123]],
    'destroy' => ['app.create-post.destroy', 'delete', ['post' => 123]],
    'improve' => ['app.create-post.improve', 'post', ['post' => 123]],
    'scenes' => ['app.create-post.scenes.generate', 'post', ['post' => 123]],
]);

function projectWithSelectedVideoImage(array $imageAttributes = []): array
{
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_VIDEO]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create([
            'title' => 'Campaign video',
            'improved_body' => 'Turn the campaign into a short video.',
        ]);
    $scene = PostScene::factory()
        ->for($post)
        ->create();
    $image = GeneratedImage::factory()
        ->for($post)
        ->for($scene, 'scene')
        ->create([
            'image_url' => 'https://example.com/image.png',
            'is_selected' => true,
            'status' => GeneratedImageStatus::Completed,
            ...$imageAttributes,
        ]);

    return [
        'user' => $user,
        'project' => $project,
        'post' => $post,
        'image' => $image,
    ];
}

function squarePngBytes(): string
{
    $image = imagecreatetruecolor(32, 32);
    $background = imagecolorallocate($image, 255, 255, 255);

    imagefill($image, 0, 0, $background);

    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);

    return is_string($bytes) ? $bytes : '';
}
