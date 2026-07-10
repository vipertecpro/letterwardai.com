<?php

use App\Enums\GeneratedVideoStatus;
use App\Models\AiRequestLog;
use App\Models\AuditLog;
use App\Models\CompanySubscription;
use App\Models\Country;
use App\Models\GeneratedVideo;
use App\Models\Invoice;
use App\Models\PaymentRecord;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\PlatformSetting;
use App\Models\Post;
use App\Models\Project;
use App\Models\StripeWebhookEvent;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\StripePlanSyncService;
use App\Services\Platform\PlatformSettingsService;
use App\Services\System\SystemLogReader;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;

test('super admin can view and update platform ai settings', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('super-admin.settings.ai.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/settings/ai')
            ->has('aiSettings')
            ->where('openAiChatModels.status', 'missing_key'));

    $this->actingAs($admin)
        ->patch(route('super-admin.settings.ai.update'), [
            'ai_provider' => 'openai',
            'openai_api_key' => 'sk-openai-platform-secret',
            'openai_base_url' => 'https://api.openai.test',
            'ai_text_model' => 'gpt-platform-test',
            'ai_image_model' => 'gpt-image-test',
            'ai_video_model' => 'sora-2',
            'ai_temperature' => 0.15,
        ])
        ->assertRedirect()
        ->assertSessionHas('toast', [
            'type' => 'success',
            'message' => 'Platform AI settings saved.',
        ]);

    $settings = app(PlatformSettingsService::class)->aiSettings();

    expect($settings['ai_provider'])->toBe('openai')
        ->and($settings['ai_text_model'])->toBe('gpt-platform-test')
        ->and($settings['openai_base_url'])->toBe('https://api.openai.test')
        ->and($settings['openai_api_key_configured'])->toBeTrue()
        ->and($settings['ai_image_model'])->toBe('gpt-image-test')
        ->and($settings['ai_video_model'])->toBe('sora-2')
        ->and(PlatformSetting::query()->count())->toBe(1)
        ->and(PlatformSetting::firstOrFail()->value['openai_api_key'])->not->toBe('sk-openai-platform-secret')
        ->and(app(PlatformSettingsService::class)->openAiApiKey())->toBe('sk-openai-platform-secret');

    Http::fake([
        'api.openai.test/v1/models' => Http::response([
            'data' => [
                ['id' => 'gpt-5.5'],
                ['id' => 'text-embedding-3-small'],
                ['id' => 'tts-1'],
                ['id' => 'gpt-4.1'],
                ['id' => 'whisper-1'],
            ],
        ]),
    ]);

    $this->actingAs($admin)
        ->get(route('super-admin.settings.ai.edit'))
        ->assertOk()
        ->assertDontSee('sk-openai-platform-secret')
        ->assertInertia(fn (Assert $page) => $page
            ->where('openAiChatModels.status', 'loaded')
            ->has('openAiChatModels.models', 2)
            ->where('openAiChatModels.models.0.id', 'gpt-5.5')
            ->where('openAiChatModels.models.1.id', 'gpt-4.1'));

    Http::assertSent(fn ($request) => $request->url() === 'https://api.openai.test/v1/models'
        && in_array('Bearer sk-openai-platform-secret', $request->header('Authorization') ?? [], true));
});

test('super admin can test configured ai provider from ai settings', function () {
    $admin = User::factory()->superAdmin()->create();

    app(PlatformSettingsService::class)->updateAiSettings([
        'openai_api_key' => 'sk-openai-platform-secret',
        'openai_base_url' => 'https://api.openai.test',
        'ai_text_model' => 'gpt-platform-test',
        'ai_image_model' => 'gpt-image-test',
        'ai_video_model' => 'sora-2',
    ]);

    $this->actingAs($admin)
        ->get(route('super-admin.settings.ai.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/settings/ai')
            ->where('aiSettings.ai_text_model', 'gpt-platform-test')
            ->where('aiSettings.openai_api_key_configured', true)
            ->where('testResult', null));

    Http::fake([
        'api.openai.test/v1/responses' => Http::response([
            'output_text' => 'Provider test passed.',
        ]),
    ]);

    $response = $this->actingAs($admin)
        ->post(route('super-admin.ai-tester.store'), [
            'prompt' => 'Confirm the provider is working.',
        ])
        ->assertRedirect();

    $result = $response->getSession()->get('aiProviderTestResult');

    expect($result['status'])->toBe('success')
        ->and($result['answer'])->toBe('Provider test passed.')
        ->and($result['model'])->toBe('gpt-platform-test')
        ->and($result['response_time_ms'])->toBeInt();

    Http::assertSent(fn ($request) => $request->url() === 'https://api.openai.test/v1/responses'
        && in_array('Bearer sk-openai-platform-secret', $request->header('Authorization') ?? [], true)
        && $request['model'] === 'gpt-platform-test'
        && $request['input'] === 'Confirm the provider is working.');
});

test('super admin ai provider tester surfaces quota and rate limit failures', function () {
    $admin = User::factory()->superAdmin()->create();

    app(PlatformSettingsService::class)->updateAiSettings([
        'openai_api_key' => 'sk-openai-platform-secret',
        'openai_base_url' => 'https://api.openai.test',
        'ai_text_model' => 'gpt-platform-test',
        'ai_image_model' => 'gpt-image-test',
        'ai_video_model' => 'sora-2',
    ]);

    Http::fake([
        'api.openai.test/v1/responses' => Http::response([
            'error' => [
                'message' => 'You exceeded your current quota.',
            ],
        ], 429),
    ]);

    $response = $this->actingAs($admin)
        ->post(route('super-admin.ai-tester.store'), [
            'prompt' => 'Confirm the provider is working.',
        ])
        ->assertRedirect();

    $result = $response->getSession()->get('aiProviderTestResult');

    expect($result['status'])->toBe('failed')
        ->and($result['error_type'])->toBe('quota_or_rate_limit')
        ->and($result['http_status'])->toBe(429)
        ->and($result['error'])->toBe('You exceeded your current quota.');
});

test('super admin can view stripe configuration status without secret leakage', function () {
    config()->set('services.stripe.publishable_key', 'pk_test_visible_status_only');
    config()->set('services.stripe.secret_key', 'sk_test_do_not_render');
    config()->set('services.stripe.webhook_secret', 'whsec_do_not_render');
    StripeWebhookEvent::factory()->create([
        'event_type' => 'invoice.payment_failed',
        'status' => StripeWebhookEvent::STATUS_FAILED,
        'error_message' => 'Payment method failed.',
    ]);

    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('super-admin.settings.stripe.edit'))
        ->assertOk()
        ->assertDontSee('sk_test_do_not_render')
        ->assertDontSee('whsec_do_not_render')
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/settings/stripe')
            ->where('stripeStatus.publishable_key_configured', true)
            ->where('stripeStatus.secret_key_configured', true)
            ->where('stripeStatus.webhook_secret_configured', true)
            ->has('recentFailedEvents', 1));
});

test('super admin dashboard exposes system health and recent failures', function () {
    $admin = User::factory()->superAdmin()->create();
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['name' => 'Acme Operations']);
    $workspace->users()->attach($user->id, ['role' => User::ROLE_COMPANY_ADMIN]);
    AiRequestLog::create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'question' => 'What is the policy? sk_test_questionsecret',
        'model' => 'gpt-test',
        'status' => 'provider_quota_exceeded',
        'error_message' => 'OpenAI quota exceeded for sk_test_errorsecret.',
        'response_time_ms' => 730,
    ]);
    $project = Project::factory()
        ->for($workspace)
        ->for($user)
        ->create(['name' => 'Launch Campaign']);
    $post = Post::factory()
        ->for($project)
        ->for($user)
        ->create(['title' => 'Launch Post']);
    GeneratedVideo::factory()
        ->for($post)
        ->create([
            'status' => GeneratedVideoStatus::Failed,
            'error_message' => 'Video generation failed because the provider could not access sk_test_videoerror.',
            'metadata' => [
                'provider' => 'openai',
                'provider_error_message' => 'OpenAI could not download sk_live_reference.',
                'provider_error' => [
                    'authorization' => 'Bearer sk_live_secret',
                ],
            ],
        ]);

    $this->mock(SystemLogReader::class, function (MockInterface $mock): void {
        $mock->shouldReceive('latest')
            ->once()
            ->with(8)
            ->andReturn([
                [
                    'timestamp' => '2026-07-01 22:10:00',
                    'environment' => 'local',
                    'level' => 'ERROR',
                    'message' => 'Asset generation failed.',
                    'details' => "Asset generation failed.\n{\"token\":\"[redacted]\"}",
                    'context' => "{\n    \"token\": \"[redacted]\"\n}",
                ],
            ]);
    });

    $this->actingAs($admin)
        ->get(route('super-admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/dashboard')
            ->where('stats.failed_ai_requests', 1)
            ->where('systemHealth.failed_asset_generations', 1)
            ->where('systemHealth.failed_ai_requests', 1)
            ->where('systemHealth.quota_failures', 1)
            ->where('systemHealth.recent_system_logs', 1)
            ->where('recentAiFailures.0.workspace.name', 'Acme Operations')
            ->where('recentAiFailures.0.status', 'provider_quota_exceeded')
            ->where('recentAiFailures.0.question', 'What is the policy? sk_test_[redacted]')
            ->where('recentAiFailures.0.error_message', 'OpenAI quota exceeded for sk_test_[redacted].')
            ->where('recentAiFailures.0.response_time_ms', 730)
            ->where('recentVideoFailures.0.project_name', 'Launch Campaign')
            ->where('recentVideoFailures.0.post_title', 'Launch Post')
            ->where('recentVideoFailures.0.error_message', 'Video generation failed because the provider could not access sk_test_[redacted].')
            ->where('recentVideoFailures.0.metadata.provider_error_message', 'OpenAI could not download sk_live_[redacted].')
            ->where('recentVideoFailures.0.metadata.provider_error.authorization', '[redacted]')
            ->where('recentSystemLogs.0.level', 'ERROR')
            ->where('recentSystemLogs.0.details', "Asset generation failed.\n{\"token\":\"[redacted]\"}")
            ->where('recentSystemLogs.0.context', "{\n    \"token\": \"[redacted]\"\n}"));
});

test('super admin ai usage logs include redacted full details', function () {
    $admin = User::factory()->superAdmin()->create();
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['name' => 'Acme Operations']);
    $workspace->users()->attach($user->id, ['role' => User::ROLE_COMPANY_ADMIN]);

    AiRequestLog::create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'question' => "Review this campaign.\nsk_test_questionsecret",
        'model' => 'gpt-test',
        'status' => 'failed',
        'error_message' => "Provider failed.\nsk_live_errorsecret",
        'response_time_ms' => 512,
        'total_tokens' => 123,
    ]);

    $this->actingAs($admin)
        ->get(route('super-admin.ai-usage-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/ai-usage-logs/index')
            ->where('logs.data.0.company', 'Acme Operations')
            ->where('logs.data.0.user', $user->name)
            ->where('logs.data.0.question', "Review this campaign.\nsk_test_[redacted]")
            ->where('logs.data.0.error_message', "Provider failed.\nsk_live_[redacted]")
            ->where('logs.data.0.response_time_ms', 512));
});

test('super admin can trigger stripe plan sync from settings', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->mock(StripePlanSyncService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('sync')->once()->andReturn(['Synced Starter INR.']);
    });

    $this->actingAs($admin)
        ->post(route('super-admin.settings.stripe.sync-plans'))
        ->assertRedirect();
});

test('super admin can manage dynamic billing catalog records', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->post(route('super-admin.plans.store'), [
            'name' => 'Dynamic Starter',
            'slug' => 'dynamic-starter',
            'short_description' => 'For small operations teams.',
            'description' => 'Entry-level Content Studio plan.',
            'badge_label' => 'Launch',
            'display_order' => 12,
            'currency' => 'inr',
            'max_users' => 3,
            'max_projects' => 40,
            'monthly_ai_credits' => 500,
            'max_storage_mb' => 1024,
            'max_generated_assets' => 250,
            'max_video_minutes' => 30,
            'ai_enabled' => true,
            'post_generation_enabled' => true,
            'image_generation_enabled' => true,
            'video_generation_enabled' => true,
            'asset_downloads_enabled' => true,
            'is_active' => true,
            'is_public' => true,
            'is_featured' => true,
            'is_custom' => false,
            'billing_type' => Plan::BILLING_TYPE_SUBSCRIPTION,
        ])
        ->assertRedirect();

    $plan = Plan::where('slug', 'dynamic-starter')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('super-admin.plans.features.store', $plan), [
            'label' => 'AI post generation',
            'description' => 'Generate campaign-ready posts from project context.',
            'is_highlighted' => true,
            'is_available' => true,
            'display_order' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('super-admin.countries.store'), [
            'name' => 'Singapore',
            'iso2' => 'sg',
            'iso3' => 'sgp',
            'currency_code' => 'sgd',
            'currency_symbol' => 'S$',
            'locale' => 'en_SG',
            'is_active' => true,
            'is_default' => true,
            'display_order' => 2,
        ])
        ->assertRedirect();

    $country = Country::where('iso2', 'SG')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('super-admin.plan-prices.store'), [
            'plan_id' => $plan->id,
            'country_id' => $country->id,
            'currency_code' => 'sgd',
            'currency_symbol' => 'S$',
            'monthly_amount' => 29,
            'yearly_amount' => 290,
            'monthly_compare_at_amount' => 39,
            'yearly_compare_at_amount' => 390,
            'is_active' => true,
            'is_public' => true,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->patch(route('super-admin.billing-settings.update'), [
            'default_country' => 'SG',
            'default_currency' => 'SGD',
            'fallback_country' => 'OT',
            'fallback_currency' => 'USD',
            'enable_yearly_pricing' => true,
            'enable_free_trial' => true,
            'trial_days' => 21,
            'grace_period_days' => 5,
            'allow_country_switcher' => true,
            'require_country_change_approval' => false,
            'enable_stripe_checkout' => true,
            'enable_manual_billing' => true,
            'enable_public_pricing_page' => true,
        ])
        ->assertRedirect();

    expect($plan->refresh())
        ->currency->toBe('INR')
        ->short_description->toBe('For small operations teams.')
        ->and(PlanFeature::where('plan_id', $plan->id)->where('label', 'AI post generation')->exists())->toBeTrue()
        ->and($country->refresh()->currency_code)->toBe('SGD')
        ->and(PlanPrice::where('plan_id', $plan->id)->where('country_id', $country->id)->where('monthly_amount', 29)->exists())->toBeTrue()
        ->and(PlatformSetting::where('group', 'billing')->where('key', 'settings')->firstOrFail()->value['trial_days'])->toBe(21)
        ->and(AuditLog::where('action', 'billing.plan_created')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'billing.plan_feature_created')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'billing.country_created')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'billing.plan_price_created')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'billing.settings_updated')->exists())->toBeTrue();
});

test('super admin manual subscriptions preserve price snapshots', function () {
    $admin = User::factory()->superAdmin()->create();
    $workspace = Workspace::factory()->create();
    $plan = Plan::factory()->business()->create(['name' => 'Snapshot Business']);
    $country = Country::factory()->create([
        'iso2' => 'US',
        'currency_code' => 'USD',
        'currency_symbol' => '$',
    ]);
    $planPrice = PlanPrice::factory()->create([
        'plan_id' => $plan->id,
        'country_id' => $country->id,
        'currency_code' => 'USD',
        'currency_symbol' => '$',
        'monthly_amount' => 149,
        'yearly_amount' => 1490,
    ]);

    $this->actingAs($admin)
        ->post(route('super-admin.subscriptions.store'), [
            'workspace_id' => $workspace->id,
            'plan_id' => $plan->id,
            'plan_price_id' => $planPrice->id,
            'billing_country_code' => 'US',
            'currency_code' => 'USD',
            'status' => CompanySubscription::STATUS_ACTIVE,
            'billing_cycle' => 'yearly',
            'current_period_ends_at' => now()->addYear()->toDateString(),
        ])
        ->assertRedirect();

    $subscription = CompanySubscription::where('workspace_id', $workspace->id)->firstOrFail();

    expect($subscription->plan_price_id)->toBe($planPrice->id)
        ->and($subscription->price_snapshot)->toBe(1490)
        ->and($subscription->currency_symbol)->toBe('$')
        ->and($subscription->billing_country_code)->toBe('US')
        ->and($subscription->plan_name_snapshot)->toBe('Snapshot Business')
        ->and(AuditLog::where('action', AuditLog::MANUAL_SUBSCRIPTION_CREATED)->exists())->toBeTrue();
});

test('super admin can view all users and user detail', function () {
    $admin = User::factory()->superAdmin()->create();
    $user = User::factory()->create(['name' => 'Letterward Operator']);
    $workspace = Workspace::factory()->create(['owner_id' => $user->id, 'name' => 'Letterward Client']);
    $workspace->users()->attach($user->id, ['role' => User::ROLE_COMPANY_ADMIN]);
    Project::factory()->create(['workspace_id' => $workspace->id, 'user_id' => $user->id]);
    $this->actingAs($admin)
        ->get(route('super-admin.users.index', ['search' => 'Operator']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/users/index')
            ->where('users.data.0.name', 'Letterward Operator'));

    $this->actingAs($admin)
        ->get(route('super-admin.users.show', $user))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/users/show')
            ->where('platformUser.name', 'Letterward Operator')
            ->where('stats.projects', 1));
});

test('company users cannot access super admin management pages', function (string $route) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route($route))
        ->assertForbidden();
})->with([
    'super-admin.settings.ai.edit',
    'super-admin.ai-tester.index',
    'super-admin.settings.stripe.edit',
    'super-admin.users.index',
    'super-admin.payments.index',
    'super-admin.plans.index',
    'super-admin.plan-prices.index',
    'super-admin.countries.index',
    'super-admin.subscriptions.index',
    'super-admin.billing-settings.edit',
]);

test('company users cannot update super admin ai settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('super-admin.settings.ai.update'), [
            'ai_provider' => 'openai',
            'openai_api_key' => 'sk-openai-platform-secret',
            'openai_base_url' => 'https://api.openai.test',
            'ai_text_model' => 'gpt-platform-test',
            'ai_image_model' => 'gpt-image-test',
            'ai_video_model' => 'sora-2',
            'ai_temperature' => 0.15,
        ])
        ->assertForbidden();
});

test('super admin payments page exposes totals grouped by currency and supports filters', function () {
    $admin = User::factory()->superAdmin()->create();
    $workspace = Workspace::factory()->create(['name' => 'Paying Company']);
    $otherWorkspace = Workspace::factory()->create(['name' => 'Other Company']);
    $invoice = Invoice::factory()->create([
        'workspace_id' => $workspace->id,
        'invoice_number' => 'LW-PAID-1',
    ]);

    PaymentRecord::factory()->create([
        'workspace_id' => $workspace->id,
        'invoice_id' => $invoice->id,
        'amount' => 5000,
        'currency' => 'INR',
        'status' => PaymentRecord::STATUS_CONFIRMED,
        'provider' => 'manual',
        'payment_date' => now(),
    ]);
    PaymentRecord::factory()->create([
        'workspace_id' => $workspace->id,
        'amount' => 20,
        'currency' => 'USD',
        'status' => PaymentRecord::STATUS_CONFIRMED,
        'provider' => 'stripe',
        'payment_date' => now(),
    ]);
    PaymentRecord::factory()->create([
        'workspace_id' => $otherWorkspace->id,
        'amount' => 10,
        'currency' => 'USD',
        'status' => PaymentRecord::STATUS_FAILED,
        'provider' => 'stripe',
        'payment_date' => now()->subMonth(),
    ]);

    $this->actingAs($admin)
        ->get(route('super-admin.payments.index', [
            'company' => $workspace->id,
            'status' => PaymentRecord::STATUS_CONFIRMED,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('super-admin/billing/payments/index')
            ->where('payments.data.0.workspace.name', 'Paying Company')
            ->where('totals.received_by_currency.0.currency', 'INR')
            ->where('totals.received_by_currency.0.total_amount', 5000)
            ->where('totals.received_by_currency.1.currency', 'USD')
            ->where('totals.received_by_currency.1.total_amount', 20));
});
