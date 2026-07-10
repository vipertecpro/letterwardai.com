<?php

use App\Models\Channel;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AI\AiAnswerProvider;
use App\Services\Billing\BillingService;
use Inertia\Testing\AssertableInertia as Assert;

test('super admin can configure dynamic channels', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->post(route('super-admin.channels.store'), [
            'name' => 'LinkedIn',
            'slug' => 'linkedin',
            'color' => '#0A66C2',
            'character_limit' => 3000,
            'caption_limit' => 3000,
            'recommended_hashtags' => ['#linkedin', '#campaign'],
            'recommended_image_count' => 1,
            'recommended_video_duration_seconds' => 60,
            'recommended_tone' => 'Professional',
            'aspect_ratio' => '1.91:1',
            'description_limit' => 3000,
            'display_order' => 10,
            'status' => Channel::STATUS_ACTIVE,
            'future_api_credentials_enabled' => true,
            'future_oauth_enabled' => true,
            'future_auto_publishing_enabled' => false,
        ])
        ->assertRedirect();

    $channel = Channel::where('slug', 'linkedin')->firstOrFail();

    expect($channel->settings()->where('key', 'character_limit')->exists())->toBeTrue()
        ->and($channel->recommended_hashtags)->toBe(['#linkedin', '#campaign']);

    $this->actingAs($admin)
        ->get(route('super-admin.channels.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/channels/index')
            ->where('channels.data.0.slug', 'linkedin'));
});

test('project post generation respects configured channel settings', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'owner_id' => $user->id,
        'monthly_ai_credits' => 10,
    ]);
    $workspace->users()->attach($user->id, ['role' => User::ROLE_COMPANY_ADMIN]);

    app(BillingService::class)->activeSubscription($workspace)?->delete();

    $workspace->subscriptions()->create([
        'plan_name_snapshot' => 'Free Trial',
        'status' => 'trialing',
        'billing_cycle' => 'monthly',
        'provider' => 'manual',
        'trial_ends_at' => now()->addDays(7),
        'current_period_starts_at' => now(),
        'current_period_ends_at' => now()->addMonth(),
    ]);

    Channel::factory()->create([
        'name' => 'LinkedIn',
        'slug' => 'linkedin',
        'character_limit' => 3000,
        'recommended_hashtags' => ['#linkedin'],
        'recommended_image_count' => 1,
        'status' => Channel::STATUS_ACTIVE,
    ]);

    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'target_platform' => 'LinkedIn',
    ]);

    $this->mock(AiAnswerProvider::class, function ($mock): void {
        $mock->shouldReceive('answer')
            ->once()
            ->withArgs(function (string $systemPrompt, string $prompt): bool {
                return str_contains($prompt, '"character_limit":3000')
                    && str_contains($prompt, '#linkedin');
            })
            ->andReturn(json_encode([
                'title' => 'Launch update',
                'improved_body' => 'A concise LinkedIn-ready launch update.',
                'hashtags' => ['#linkedin'],
            ], JSON_THROW_ON_ERROR));
    });

    $this->actingAs($user)
        ->post(route('app.projects.post.generate', $project), [
            'raw_idea' => 'Launch our new product workflow.',
            'target_platform' => 'LinkedIn',
            'tone' => 'Professional',
        ])
        ->assertRedirect(route('app.projects.show', $project));

    expect($project->fresh()->channels()->where('slug', 'linkedin')->exists())->toBeTrue();
});
