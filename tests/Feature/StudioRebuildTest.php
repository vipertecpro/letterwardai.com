<?php

use App\Enums\GeneratedImageStatus;
use App\Enums\PostStatus;
use App\Jobs\Mvp\GeneratePostImages;
use App\Jobs\Mvp\GenerateProjectPost;
use App\Jobs\Mvp\GenerateProjectVideo;
use App\Models\GeneratedImage;
use App\Models\Post;
use App\Models\PostScene;
use App\Models\Project;
use App\Models\User;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('dashboard and dedicated create project page expose distinct studio payloads', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    Project::factory()
        ->count(2)
        ->for($workspace)
        ->for($user)
        ->create();

    $this->actingAs($user)
        ->get(route('app.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('dashboard')
            ->where('metrics.active_projects', 2)
            ->has('continueProjects', 2)
            ->has('recentProjects', 2)
            ->missing('projects'));

    $this->actingAs($user)
        ->get(route('app.projects.create', ['idea' => 'Launch the new service']))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/create')
            ->where('initialIdea', 'Launch the new service')
            ->has('options.channels')
            ->has('options.tones'));
});

test('projects library uses backend pagination and renders one lifecycle tab at a time', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

    Project::factory()
        ->count(12)
        ->for($workspace)
        ->for($user)
        ->create();

    $archived = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['name' => 'Archived campaign']);
    $archived->delete();

    $this->actingAs($user)
        ->get(route('app.projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/index')
            ->where('tab', 'active')
            ->where('projects.total', 12)
            ->where('projects.per_page', 9)
            ->has('projects.data', 9)
            ->where('projects.current_page', 1));

    $this->actingAs($user)
        ->get(route('app.projects.index', [
            'tab' => 'archived',
            'search' => 'Archived',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/index')
            ->where('tab', 'archived')
            ->where('projects.total', 1)
            ->has('projects.data', 1)
            ->where('projects.data.0.name', 'Archived campaign'));
});

test('post generation queues once and persists queued state before work begins', function () {
    Queue::fake();

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();

    $payload = [
        'name' => 'Queued launch',
        'description' => 'Launch brief',
        'raw_idea' => 'Launch brief',
        'channels' => ['LinkedIn'],
        'tone' => 'Professional',
    ];

    $this->actingAs($user)
        ->post(route('app.projects.post.generate', $project), $payload)
        ->assertRedirect(route('app.projects.show', $project));

    $post = Post::query()->firstOrFail();

    expect($post->status)->toBe(PostStatus::Queued)
        ->and($project->fresh()->current_step)->toBe(Project::STEP_GENERATE_POST);

    Queue::assertPushed(GenerateProjectPost::class, fn (GenerateProjectPost $job): bool => $job->postId === $post->id);

    $this->actingAs($user)
        ->post(route('app.projects.post.generate', $project), $payload)
        ->assertRedirect();

    Queue::assertPushedTimes(GenerateProjectPost::class, 1);
});

test('image and video actions persist queued records and dispatch background jobs', function () {
    Queue::fake();

    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['current_step' => Project::STEP_GENERATE_IMAGES]);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create([
            'status' => PostStatus::Ready,
            'image_status' => Post::IMAGE_STATUS_NOT_STARTED,
        ]);
    $scene = PostScene::factory()->for($post)->create();

    $this->actingAs($user)
        ->post(route('app.posts.images.generate', $post))
        ->assertRedirect();

    expect($post->fresh()->image_status)->toBe(Post::IMAGE_STATUS_QUEUED)
        ->and(GeneratedImage::query()->firstOrFail()->status)->toBe(GeneratedImageStatus::Pending);

    Queue::assertPushed(GeneratePostImages::class, fn (GeneratePostImages $job): bool => $job->postId === $post->id);

    $image = GeneratedImage::query()->firstOrFail();
    $image->forceFill([
        'is_selected' => true,
        'status' => GeneratedImageStatus::Completed,
        'image_url' => 'https://example.com/reference.png',
    ])->save();
    $post->forceFill(['image_status' => Post::IMAGE_STATUS_COMPLETED])->save();
    $project->forceFill(['current_step' => Project::STEP_GENERATE_VIDEO])->save();

    $this->actingAs($user)
        ->post(route('app.projects.videos.generate', $project), [
            'title' => 'Launch video',
            'aspect_ratio' => '9:16',
            'duration_seconds' => 4,
        ])
        ->assertRedirect();

    $video = $post->videos()->firstOrFail();

    expect($video->status->value)->toBe('queued')
        ->and($video->title)->toBe('Launch video');

    Queue::assertPushed(GenerateProjectVideo::class, fn (GenerateProjectVideo $job): bool => $job->generatedVideoId === $video->id);

    $this->actingAs($user)
        ->get(route('app.projects.show', ['project' => $project, 'tab' => 'video']))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('projects/show')
            ->where('activeTab', 'video')
            ->where('tabStatuses.post', 'ready')
            ->where('tabStatuses.images', 'completed')
            ->where('tabStatuses.video', 'queued'));
});
