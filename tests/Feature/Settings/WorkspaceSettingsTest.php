<?php

use App\Models\User;
use App\Services\Workspaces\WorkspaceProvisioner;

test('company settings can be updated', function () {
    $user = User::factory()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

    $this->actingAs($user)
        ->patch(route('app.settings.company.update'), [
            'name' => 'Letterward Client Success',
            'company_email' => 'ops@example.com',
            'company_phone' => '+1 555 0199',
            'company_website' => 'https://example.com',
        ])
        ->assertRedirect(route('app.settings.company.edit', absolute: false));

    $workspace->refresh();

    expect($workspace->name)->toBe('Letterward Client Success')
        ->and($workspace->company_email)->toBe('ops@example.com')
        ->and($workspace->company_profile_completed_at)->not->toBeNull();
});

test('company users cannot access platform ai settings in the app panel', function () {
    $user = User::factory()->create();
    app(WorkspaceProvisioner::class)->ensureFor($user);

    $this->actingAs($user)
        ->get('/app/settings/ai')
        ->assertNotFound();
});
