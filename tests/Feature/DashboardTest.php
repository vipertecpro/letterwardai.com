<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from the dashboard route to the login page', function () {
    $response = $this->get(route('app.dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can view the dashboard route', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('app.dashboard'));
    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('dashboard')
            ->has('continueProjects')
            ->has('recentProjects')
            ->has('metrics.active_projects')
            ->has('metrics.generated_assets'));
});
