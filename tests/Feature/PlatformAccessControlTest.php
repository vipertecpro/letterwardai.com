<?php

use App\Models\CompanySubscription;
use App\Models\User;
use App\Services\Workspaces\WorkspaceProvisioner;

test('company users cannot access super admin routes', function () {
    $companyUser = User::factory()->companyAdmin()->create();

    $this->actingAs($companyUser)
        ->get(route('super-admin.dashboard'))
        ->assertForbidden();
});

test('super admins cannot access company app routes', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get(route('app.projects.index'))
        ->assertForbidden();
});

test('workspace provisioning still creates a billing trial while billing schema is preserved', function () {
    $user = User::factory()->create();

    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

    expect($workspace->users()->whereKey($user->id)->exists())->toBeTrue()
        ->and($workspace->subscriptions()->where('status', CompanySubscription::STATUS_TRIALING)->exists())->toBeTrue();
});

test('retired management actions redirect to the projects area', function (string $route, string $method, array $parameters = []) {
    $user = User::factory()->companyAdmin()->create();

    $response = $this->actingAs($user)
        ->{$method}(route($route, $parameters), [
            'email' => 'team@example.com',
            'role' => User::ROLE_TEAM_MEMBER,
        ]);

    $response->assertRedirect(route('app.projects.index'));
})->with([
    'team invitation' => ['app.team.invitations.store', 'post'],
    'team deactivate' => ['app.team.members.deactivate', 'patch', ['user' => 123]],
    'team activate' => ['app.team.members.activate', 'patch', ['user' => 123]],
    'team cancel invitation' => ['app.team.invitations.cancel', 'patch', ['invitation' => 123]],
]);
