<?php

use App\Models\Project;
use App\Models\User;
use App\Services\UsageTrackingService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from Letterward AI app pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with([
    'app.dashboard',
    'app.create-post.index',
    'app.projects.create',
    'app.projects.index',
    'app.generate-images.index',
    'app.generate-video.index',
    'app.creations.index',
    'app.team.index',
    'app.usage.index',
    'app.billing.index',
    'app.settings.company.edit',
]);

test('authenticated users can access projects area pages', function (string $route) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route($route))
        ->assertOk();
})->with([
    'app.dashboard',
    'app.projects.create',
    'app.projects.index',
    'app.settings.company.edit',
    'app.settings.billing.edit',
]);

test('app header shares compact studio usage summary', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $workspace->forceFill([
        'max_projects' => 3,
        'monthly_ai_credits' => 10,
        'max_storage_mb' => 250,
    ])->save();

    Project::factory()
        ->for($workspace)
        ->for($user)
        ->create();

    app(UsageTrackingService::class)->recordAiCredits(
        $workspace,
        $user,
        2,
        UsageTrackingService::CREDIT_ACTION_POST_GENERATION,
    );

    $this->actingAs($user)
        ->get(route('app.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('workspace.usage_summary.plan_name', 'Free Trial')
            ->where('workspace.usage_summary.ai_credits_used', 2)
            ->where('workspace.usage_summary.ai_credits_remaining', 8)
            ->where('workspace.usage_summary.monthly_ai_credits', 10)
            ->where('workspace.usage_summary.projects_used', 1)
            ->where('workspace.usage_summary.max_projects', 3)
            ->where('workspace.usage_summary.storage_limit_mb', 250)
            ->has('workspace.usage_summary.next_billing_label')
            ->has('workspace.usage_summary.next_billing_date'));
});

test('retired company app entry points redirect to the projects area', function (string $route) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route($route))
        ->assertRedirect(route('app.projects.index'));
})->with([
    'app.create-post.index',
    'app.generate-images.index',
    'app.generate-video.index',
    'app.creations.index',
    'app.team.index',
    'app.usage.index',
]);

test('retired company app write routes redirect without exposing old workflows', function (string $route, array $parameters = []) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route($route, $parameters))
        ->assertRedirect(route('app.projects.index'));
})->with([
    'generate images all' => ['app.generate-images.generate-all', ['post' => 123]],
    'generate image' => ['app.generate-images.generate', ['postScene' => 123]],
    'regenerate images' => ['app.generate-images.regenerate'],
    'team invitation' => ['app.team.invitations.store'],
]);

test('app sidebar exposes dashboard projects and bottom settings for company users', function () {
    $layout = file_get_contents(resource_path('js/layouts/app/ai-app-layout.tsx'));

    expect($layout)
        ->toContain("title: 'Dashboard'")
        ->toContain("title: 'Projects'")
        ->toContain('tooltip="Settings"')
        ->toContain('<SidebarFooter')
        ->not->toContain("title: 'Create Post'")
        ->not->toContain("title: 'Generate Images'")
        ->not->toContain("title: 'Generate Video'")
        ->not->toContain("title: 'My Creations'")
        ->not->toContain("title: 'Knowledge Chat'")
        ->not->toContain("title: 'Documents'")
        ->not->toContain("title: 'Team Members'")
        ->not->toContain("title: 'Usage'")
        ->not->toContain("title: 'Billing'");
});

test('settings layout keeps account and company management available', function () {
    $layout = file_get_contents(resource_path('js/layouts/settings/layout.tsx'));
    $settingsRoutes = file_get_contents(base_path('routes/settings.php'));

    expect($layout)
        ->toContain("title: 'Company'")
        ->toContain("title: 'Billing'")
        ->toContain("title: 'Profile'")
        ->toContain("title: 'Security'")
        ->toContain("title: 'Delete account'")
        ->and($settingsRoutes)
        ->toContain("->name('settings.company.edit')")
        ->toContain("->name('settings.billing.edit')")
        ->toContain("->name('settings.profile.edit')")
        ->toContain("->name('settings.security.edit')");
});

test('settings pages use workspace studio copy without retired product language', function () {
    $settingsFiles = collect([
        resource_path('js/layouts/settings/layout.tsx'),
        resource_path('js/pages/settings/company.tsx'),
        resource_path('js/pages/settings/profile.tsx'),
        resource_path('js/pages/settings/security.tsx'),
        resource_path('js/pages/settings/billing.tsx'),
        resource_path('js/components/delete-user.tsx'),
    ])->map(fn (string $path): string => file_get_contents($path))->join("\n");

    expect($settingsFiles)
        ->toContain('campaigns, posts, images, and assets')
        ->toContain('Billing management is not configured for this workspace yet.')
        ->toContain('Current plan')
        ->toContain('Invoice history')
        ->not->toContain('Knowledge Chat')
        ->not->toContain('source-backed answers')
        ->not->toContain('AI questions')
        ->not->toContain('tokens');
});
