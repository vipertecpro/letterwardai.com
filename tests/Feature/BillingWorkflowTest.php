<?php

use App\Models\CompanySubscription;
use App\Models\Country;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\UpgradeRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\StripeBillingPortalService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;

test('legacy billing index redirects to settings billing', function () {
    $user = User::factory()->companyAdmin()->create();

    $this->actingAs($user)
        ->get(route('app.billing.index'))
        ->assertRedirect(route('app.settings.billing.edit'));
});

test('company admins can view billing foundation in settings', function () {
    config(['services.stripe.secret_key' => null]);

    $country = Country::factory()->create([
        'name' => 'India',
        'iso2' => 'IN',
        'currency_code' => 'INR',
        'currency_symbol' => 'Rs',
        'is_default' => true,
    ]);
    $freeTrial = Plan::factory()->create([
        'name' => 'Free Trial',
        'slug' => Plan::FREE_TRIAL,
        'display_order' => 0,
    ]);
    $starter = Plan::factory()->starter()->create(['display_order' => 10]);
    $business = Plan::factory()->business()->create(['display_order' => 20]);

    foreach ([$freeTrial, $starter, $business] as $plan) {
        PlanPrice::factory()
            ->for($plan)
            ->for($country)
            ->create([
                'currency_code' => 'INR',
                'currency_symbol' => 'Rs',
                'monthly_amount' => $plan->price_monthly ?? 0,
                'yearly_amount' => $plan->price_yearly,
            ]);
        PlanFeature::factory()
            ->for($plan)
            ->create([
                'label' => $plan->slug === Plan::FREE_TRIAL ? '1 campaign project' : 'Generated images',
                'is_available' => true,
            ]);
    }

    $user = User::factory()->companyAdmin()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $workspace->forceFill([
        'billing_country_code' => 'IN',
        'billing_currency_code' => 'INR',
        'plan_name' => $business->name,
    ])->save();
    $subscription = CompanySubscription::factory()
        ->for($workspace)
        ->for($business, 'plan')
        ->create([
            'plan_name_snapshot' => 'Business',
            'status' => CompanySubscription::STATUS_ACTIVE,
            'billing_cycle' => 'monthly',
            'provider' => CompanySubscription::PROVIDER_MANUAL,
            'current_period_ends_at' => now()->addMonth(),
        ]);
    Invoice::factory()
        ->for($workspace)
        ->for($subscription, 'subscription')
        ->paid()
        ->create([
            'invoice_number' => 'LW-INV-2026-1001',
            'currency' => 'INR',
            'total_amount' => 9999,
            'hosted_invoice_url' => 'https://billing.example.test/invoices/1001',
        ]);

    $response = $this->actingAs($user)
        ->get(route('app.settings.billing.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('settings/billing')
            ->where('workspace.name', $workspace->name)
            ->where('subscription.plan_name', 'Business')
            ->where('subscription.status', CompanySubscription::STATUS_ACTIVE)
            ->where('paymentMethod.label', 'Manual billing')
            ->where('stripePortal.available', false)
            ->where('invoices.0.invoice_number', 'LW-INV-2026-1001')
            ->has('plans', 3));

    expect(collect($response->inertiaProps('plans'))->pluck('slug')->all())
        ->toBe([Plan::FREE_TRIAL, Plan::STARTER, Plan::BUSINESS]);

    $businessPayload = collect($response->inertiaProps('plans'))
        ->firstWhere('slug', Plan::BUSINESS);

    expect($businessPayload['limits'])
        ->toMatchArray([
            'max_projects' => $business->max_projects,
            'monthly_ai_credits' => $business->monthly_ai_credits,
            'max_storage_mb' => $business->max_storage_mb,
        ])
        ->and(array_key_exists('max_documents', $businessPayload['limits']))->toBeFalse()
        ->and(array_key_exists('max_questions_per_month', $businessPayload['limits']))->toBeFalse();
});

test('billing portal action returns a clean unavailable state when stripe is not configured', function () {
    config(['services.stripe.secret_key' => null]);

    $user = User::factory()->companyAdmin()->create();

    $this->actingAs($user)
        ->post(route('app.settings.billing.portal'))
        ->assertRedirect()
        ->assertSessionHasErrors([
            'billing' => 'Stripe billing portal is not configured.',
        ]);
});

test('billing portal action redirects to stripe when portal session is available', function () {
    $user = User::factory()->companyAdmin()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $workspace->forceFill(['stripe_customer_id' => 'cus_test_123'])->save();

    $this->mock(StripeBillingPortalService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('createSession')
            ->once()
            ->andReturn([
                'id' => 'bps_test_123',
                'url' => 'https://billing.stripe.test/session',
            ]);
    });

    $this->actingAs($user)
        ->withHeader('X-Inertia', 'true')
        ->post(route('app.settings.billing.portal'))
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://billing.stripe.test/session');
});

test('company admins can submit a manual plan change request', function () {
    $user = User::factory()->companyAdmin()->create();
    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);
    $business = Plan::factory()->business()->create();

    $this->actingAs($user)
        ->post(route('app.billing.upgrade-requests.store'), [
            'requested_plan_id' => $business->id,
            'message' => 'Move this workspace to Business.',
        ])
        ->assertRedirect();

    $request = UpgradeRequest::query()->firstOrFail();

    expect($request)
        ->workspace_id->toBe($workspace->id)
        ->requested_plan_id->toBe($business->id)
        ->requested_plan_name->toBe('Business');
});

test('existing free trial workspaces without subscriptions are repaired before usage gates run', function () {
    $user = User::factory()->companyAdmin()->create();
    $workspace = Workspace::factory()
        ->for($user, 'owner')
        ->create([
            'plan_name' => 'Free Trial',
            'max_projects' => 1,
            'monthly_ai_credits' => 10,
            'max_storage_mb' => 250,
        ]);
    $workspace->users()->attach($user->id, ['role' => 'owner']);
    $freeTrial = Plan::factory()->freeTrial()->create();

    expect($workspace->subscriptions()->exists())->toBeFalse();

    $this->actingAs($user)
        ->post(route('app.projects.store'), [
            'name' => 'First campaign',
            'description' => 'Create a first campaign brief.',
            'target_platform' => 'LinkedIn',
            'tone' => 'Professional',
        ])
        ->assertRedirect();

    $subscription = $workspace->refresh()->subscriptions()->firstOrFail();

    expect($subscription)
        ->plan_id->toBe($freeTrial->id)
        ->plan_name_snapshot->toBe('Free Trial')
        ->status->toBe(CompanySubscription::STATUS_TRIALING)
        ->and($workspace->projects()->count())->toBe(1);
});

test('billing page uses an explicit inertia form for manual plan requests', function () {
    $billingPage = file_get_contents(resource_path('js/pages/settings/billing.tsx'));

    expect($billingPage)
        ->toContain('useForm')
        ->toContain('submitPlanRequest')
        ->toContain('requestForm.post(storeUpgradeRequest.url()')
        ->toContain('Sending request...')
        ->toContain('Request sent');
});

test('workspace provisioning still depends on preserved billing tables', function () {
    $user = User::factory()->create();

    $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

    expect(CompanySubscription::whereBelongsTo($workspace)->exists())->toBeTrue();
});

test('super admin billing routes remain available', function (string $route) {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get(route($route))
        ->assertOk();
})->with([
    'super-admin.plans.index',
    'super-admin.plan-prices.index',
    'super-admin.subscriptions.index',
    'super-admin.invoices.index',
    'super-admin.payments.index',
    'super-admin.billing-settings.edit',
]);
