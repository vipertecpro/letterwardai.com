<?php

use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Hash;

test('database seeder creates only minimal login accounts, workspace, and plans', function () {
    $this->seed();

    $admin = User::where('email', 'admin@letterwardai.test')->first();
    $companyAdmin = User::where('email', 'priya@acme.test')->first();
    $workspace = Workspace::where('slug', 'acme-content-studio')->first();

    expect($admin)
        ->not->toBeNull()
        ->name->toBe('Letterward Admin')
        ->role->toBe(User::ROLE_SUPER_ADMIN)
        ->status->toBe(User::STATUS_ACTIVE)
        ->email_verified_at->not->toBeNull()
        ->and(Hash::check('password', $admin->password))->toBeFalse()
        ->and($companyAdmin)
        ->not->toBeNull()
        ->role->toBe(User::ROLE_COMPANY_ADMIN)
        ->status->toBe(User::STATUS_ACTIVE)
        ->email_verified_at->not->toBeNull()
        ->and(Hash::check('password', $companyAdmin->password))->toBeFalse()
        ->and($workspace)
        ->not->toBeNull()
        ->name->toBe('Acme Content Studio')
        ->owner_id->toBe($companyAdmin->id)
        ->plan_name->toBe('Free Trial');

    expect($companyAdmin->workspaces()->whereKey($workspace->id)->exists())->toBeTrue()
        ->and(User::whereIn('email', ['arjun@nova.test', 'rahul@acme.test', 'sneha@nova.test'])->count())->toBe(0)
        ->and(Workspace::whereIn('slug', ['acme-operations-india', 'nova-support-us'])->count())->toBe(0)
        ->and(Plan::query()->where('is_active', true)->where('is_public', true)->orderBy('display_order')->pluck('slug')->all())
        ->toBe([Plan::FREE_TRIAL, Plan::STARTER, Plan::BUSINESS]);

    foreach ([
        'projects',
        'posts',
        'post_scenes',
        'generated_images',
        'generated_videos',
        'ai_request_logs',
        'audit_logs',
        'invoices',
        'payment_records',
        'company_subscriptions',
        'upgrade_requests',
    ] as $table) {
        $this->assertDatabaseCount($table, 0);
    }
});

test('seeded plan copy is aligned to the AI Content Studio workflow', function () {
    $this->seed();

    $planCopy = Plan::query()
        ->whereIn('slug', [Plan::FREE_TRIAL, Plan::STARTER, Plan::BUSINESS])
        ->get(['name', 'short_description', 'description'])
        ->flatMap(fn (Plan $plan): array => [
            $plan->name,
            $plan->short_description,
            $plan->description,
        ])
        ->merge(PlanFeature::query()->pluck('label'))
        ->filter()
        ->implode(' ');

    $normalizedPlanCopy = strtolower($planCopy);

    expect($normalizedPlanCopy)
        ->toContain('campaign')
        ->toContain('generated post')
        ->toContain('generated images')
        ->toContain('video')
        ->toContain('download assets')
        ->not->toContain('knowledge chat')
        ->not->toContain('source-backed')
        ->not->toContain('document assistant')
        ->not->toContain('document q&a')
        ->not->toContain('team conversations');
});

test('seeded company admins land on the projects area instead of retired pages', function () {
    $this->seed();

    $admin = User::where('email', 'priya@acme.test')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('app.team.index'))
        ->assertRedirect(route('app.projects.index'));

    $this->actingAs($admin)
        ->get(route('app.billing.index'))
        ->assertRedirect(route('app.settings.billing.edit'));
});
