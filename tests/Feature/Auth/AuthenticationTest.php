<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('app.dashboard', absolute: false));
});

test('company admins can authenticate using the company login screen', function () {
    $user = User::factory()->companyAdmin()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('app.dashboard', absolute: false));
});

test('super admins cannot authenticate using the company login screen', function () {
    $user = User::factory()->superAdmin()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors();

    $this->assertGuest();
});

test('super admin login screen can be rendered', function () {
    $this->get(route('super-admin.login'))->assertOk();
});

test('login screens use distinct company and platform presentations', function () {
    $authLayout = file_get_contents(resource_path('js/layouts/auth/auth-simple-layout.tsx'));
    $companyLogin = file_get_contents(resource_path('js/pages/auth/login.tsx'));
    $superAdminLogin = file_get_contents(resource_path('js/pages/super-admin/auth/login.tsx'));
    $appCss = file_get_contents(resource_path('css/app.css'));

    expect($authLayout)
        ->toContain('Company Workspace')
        ->toContain('Super Admin')
        ->toContain('Restricted platform access')
        ->toContain('AI Content Studio workspace')
        ->toContain('Studio workflow')
        ->toContain('Campaign Assets')
        ->toContain('letterward-animated-gradient')
        ->toContain('data-variant="auth"')
        ->toContain('data-variant="auth-panel"')
        ->not->toContain('Answer boundary')
        ->not->toContain('Sources')
        ->not->toContain('provider')
        ->and($companyLogin)
        ->toContain('AI Content Studio')
        ->toContain('Access your workspace')
        ->toContain('AI Content Studio')
        ->toContain('Content Studio')
        ->toContain('Open workspace')
        ->toContain('Create workspace')
        ->and($superAdminLogin)
        ->toContain('Platform console')
        ->toContain('Super Admin access')
        ->toContain('Restricted')
        ->toContain('Company workspace users must use the standard')
        ->not->toContain('Sign up')
        ->and($appCss)
        ->toContain('@keyframes letterward-gradient-drift')
        ->toContain("data-variant='auth'")
        ->toContain("data-variant='auth-panel'")
        ->toContain('prefers-reduced-motion: reduce');
});

test('company auth pages use content studio copy without starter wording', function () {
    $files = [
        resource_path('js/pages/auth/login.tsx'),
        resource_path('js/pages/auth/register.tsx'),
        resource_path('js/pages/auth/forgot-password.tsx'),
        resource_path('js/pages/auth/reset-password.tsx'),
        resource_path('js/pages/auth/verify-email.tsx'),
        resource_path('js/layouts/auth/auth-simple-layout.tsx'),
    ];

    $source = collect($files)
        ->map(fn (string $path): string => file_get_contents($path))
        ->implode("\n");

    expect($source)
        ->toContain('generated posts')
        ->toContain('image concepts')
        ->toContain('video drafts')
        ->toContain('downloadable assets')
        ->toContain('Recover workspace access')
        ->toContain('Set a new password')
        ->toContain('Verify your workspace email')
        ->not->toContain('Laravel')
        ->not->toContain('Knowledge Chat')
        ->not->toContain('source-backed')
        ->not->toContain('document questions')
        ->not->toContain('document AI')
        ->not->toContain('compliance assistant')
        ->not->toContain('provider')
        ->not->toContain('placeholder')
        ->not->toContain('lorem ipsum')
        ->not->toContain('token wording');
});

test('super admins can authenticate using the super admin login screen', function () {
    $user = User::factory()->superAdmin()->create();

    $response = $this->post(route('super-admin.login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('super-admin.dashboard'));
});

test('company users cannot authenticate using the super admin login screen', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->post(route('super-admin.login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors(['email']);

    $this->assertGuest();
})->with([
    User::ROLE_COMPANY_ADMIN,
    User::ROLE_TEAM_MEMBER,
]);

test('route guards keep company and super admin panels separated', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $companyUser = User::factory()->companyAdmin()->create();

    $this->get(route('app.dashboard'))
        ->assertRedirect(route('login'));

    $this->get(route('super-admin.dashboard'))
        ->assertRedirect(route('super-admin.login'));

    $this->actingAs($superAdmin)
        ->get(route('app.dashboard'))
        ->assertForbidden();

    $this->actingAs($companyUser)
        ->get(route('super-admin.dashboard'))
        ->assertForbidden();
});

test('super admins can access platform sidebar routes', function (string $route) {
    $this->withoutVite();

    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get(route($route))
        ->assertOk();
})->with([
    'super-admin.dashboard',
    'super-admin.companies.index',
    'super-admin.channels.index',
    'super-admin.ai-usage-logs.index',
    'super-admin.settings.ai.edit',
    'super-admin.plans.index',
]);

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('public.home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});
