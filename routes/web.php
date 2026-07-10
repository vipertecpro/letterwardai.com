<?php

use App\Http\Controllers\Billing\CancelledController as BillingCancelledController;
use App\Http\Controllers\Billing\CheckoutController as BillingCheckoutController;
use App\Http\Controllers\Billing\SuccessController as BillingSuccessController;
use App\Http\Controllers\Billing\UpgradeRequestController as BillingUpgradeRequestController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\Mvp\AssetDownloadController;
use App\Http\Controllers\Mvp\GeneratedImageController;
use App\Http\Controllers\Mvp\PostImageController;
use App\Http\Controllers\Mvp\PostSceneController;
use App\Http\Controllers\Mvp\ProjectController;
use App\Http\Controllers\Mvp\ProjectPostController;
use App\Http\Controllers\Mvp\ProjectVideoController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SuperAdmin\AiProviderTestController;
use App\Http\Controllers\SuperAdmin\AiUsageLogController;
use App\Http\Controllers\SuperAdmin\Auth\SuperAdminAuthenticatedSessionController;
use App\Http\Controllers\SuperAdmin\Billing\BillingSettingsController as SuperAdminBillingSettingsController;
use App\Http\Controllers\SuperAdmin\Billing\CountryController as SuperAdminBillingCountryController;
use App\Http\Controllers\SuperAdmin\Billing\InvoiceController as SuperAdminBillingInvoiceController;
use App\Http\Controllers\SuperAdmin\Billing\PaymentController as SuperAdminBillingPaymentController;
use App\Http\Controllers\SuperAdmin\Billing\PlanController as SuperAdminBillingPlanController;
use App\Http\Controllers\SuperAdmin\Billing\PlanPriceController as SuperAdminBillingPlanPriceController;
use App\Http\Controllers\SuperAdmin\Billing\StripeEventController as SuperAdminStripeEventController;
use App\Http\Controllers\SuperAdmin\Billing\SubscriptionController as SuperAdminBillingSubscriptionController;
use App\Http\Controllers\SuperAdmin\Billing\UpgradeRequestController as SuperAdminBillingUpgradeRequestController;
use App\Http\Controllers\SuperAdmin\ChannelController as SuperAdminChannelController;
use App\Http\Controllers\SuperAdmin\CompanyController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\Settings\AiSettingsController as SuperAdminAiSettingsController;
use App\Http\Controllers\SuperAdmin\Settings\StripeSettingsController as SuperAdminStripeSettingsController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use Illuminate\Support\Facades\Route;

Route::name('public.')->group(function () {
    Route::get('/', [PublicPageController::class, 'home'])->name('home');
    Route::get('features', [PublicPageController::class, 'features'])->name('features');
    Route::get('use-cases', [PublicPageController::class, 'useCases'])->name('use-cases');
    Route::get('pricing', [PublicPageController::class, 'pricing'])->name('pricing');
    Route::get('faq', [PublicPageController::class, 'faq'])->name('faq');
    Route::get('privacy-policy', [PublicPageController::class, 'privacyPolicy'])->name('privacy-policy');
    Route::get('terms', [PublicPageController::class, 'terms'])->name('terms');
    Route::get('security', [PublicPageController::class, 'security'])->name('security');
    Route::get('health', HealthController::class)->name('health');
});

Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

$temporaryMvpRedirect = fn () => redirect()->route('app.projects.index');

Route::get('invitations/{token}', [InvitationAcceptanceController::class, 'show'])->name('invitations.show');
Route::post('invitations/{token}', [InvitationAcceptanceController::class, 'store'])->name('invitations.store');

Route::middleware('guest')->group(function () {
    Route::get('super-admin/login', [SuperAdminAuthenticatedSessionController::class, 'create'])->name('super-admin.login');
    Route::post('super-admin/login', [SuperAdminAuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('super-admin.login.store');
});

Route::middleware(['auth', 'active-user', 'company-user', 'no-super-admin-company', 'verified', 'current-company', 'has-company', 'company-active'])
    ->prefix('app')
    ->name('app.')
    ->group(function () use ($temporaryMvpRedirect) {
        Route::get('dashboard', [ProjectController::class, 'dashboard'])->name('dashboard');

        Route::get('projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::patch('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
        Route::patch('projects/{project}/restore', [ProjectController::class, 'restore'])->withTrashed()->name('projects.restore');
        Route::delete('projects/{project}/force', [ProjectController::class, 'forceDestroy'])->withTrashed()->name('projects.force-destroy');
        Route::post('projects/{project}/post/generate', [ProjectPostController::class, 'generate'])->name('projects.post.generate');
        Route::post('projects/{project}/videos/generate', [ProjectVideoController::class, 'generate'])->name('projects.videos.generate');
        Route::patch('posts/{post}', [ProjectPostController::class, 'update'])->name('posts.update');
        Route::post('posts/{post}/scenes/generate', [PostSceneController::class, 'store'])->name('posts.scenes.generate');
        Route::post('posts/{post}/images/generate', [PostImageController::class, 'store'])->name('posts.images.generate');
        Route::get('images/{generatedImage}/download', [AssetDownloadController::class, 'image'])->name('images.download');
        Route::post('images/{generatedImage}/regenerate', [GeneratedImageController::class, 'regenerate'])->name('images.regenerate');
        Route::patch('images/{generatedImage}/selection', [GeneratedImageController::class, 'updateSelection'])->name('images.selection.update');
        Route::get('videos/{generatedVideo}/download', [AssetDownloadController::class, 'video'])->name('videos.download');
        Route::post('videos/{generatedVideo}/refresh', [ProjectVideoController::class, 'refresh'])->name('videos.refresh');

        Route::get('create-post', $temporaryMvpRedirect)->name('create-post.index');
        Route::post('create-post', $temporaryMvpRedirect)->name('create-post.store');
        Route::patch('create-post/{post}', $temporaryMvpRedirect)->name('create-post.update');
        Route::delete('create-post/{post}', $temporaryMvpRedirect)->name('create-post.destroy');
        Route::post('create-post/{post}/improve', $temporaryMvpRedirect)->name('create-post.improve');
        Route::post('create-post/{post}/generate-scenes', $temporaryMvpRedirect)->name('create-post.scenes.generate');

        Route::get('generate-images', $temporaryMvpRedirect)->name('generate-images.index');
        Route::post('generate-images/{post}/generate-all', $temporaryMvpRedirect)->name('generate-images.generate-all');
        Route::post('generate-images/{postScene}/generate', $temporaryMvpRedirect)->name('generate-images.generate');
        Route::post('generate-images/regenerate', $temporaryMvpRedirect)->name('generate-images.regenerate');

        Route::get('generate-video', $temporaryMvpRedirect)->name('generate-video.index');
        Route::post('generate-video', $temporaryMvpRedirect)->name('generate-video.store');
        Route::post('generate-video/{video}/preview', $temporaryMvpRedirect)->name('generate-video.preview');
        Route::post('generate-video/{video}/download', $temporaryMvpRedirect)->name('generate-video.download');

        Route::get('creations', $temporaryMvpRedirect)->name('creations.index');

        Route::get('team', $temporaryMvpRedirect)->name('team.index');
        Route::get('team-members', $temporaryMvpRedirect)->name('team-members.redirect');
        Route::post('team-members/invitations', $temporaryMvpRedirect)->name('team.invitations.store');
        Route::patch('team-members/invitations/{invitation}/cancel', $temporaryMvpRedirect)->name('team.invitations.cancel');
        Route::patch('team-members/{user}/activate', $temporaryMvpRedirect)->name('team.members.activate');
        Route::patch('team-members/{user}/deactivate', $temporaryMvpRedirect)->name('team.members.deactivate');

        Route::get('usage', $temporaryMvpRedirect)->name('usage.index');
        Route::redirect('billing', '/app/settings/billing')->name('billing.index');
        Route::post('billing/checkout/{plan}', BillingCheckoutController::class)
            ->middleware('throttle:billing-checkout')
            ->name('billing.checkout');
        Route::get('billing/success', BillingSuccessController::class)->name('billing.success');
        Route::get('billing/cancelled', BillingCancelledController::class)->name('billing.cancelled');
        Route::post('billing/upgrade-requests', [BillingUpgradeRequestController::class, 'store'])->name('billing.upgrade-requests.store');

        require __DIR__.'/settings.php';
    });

Route::middleware(['auth', 'active-user', 'super-admin', 'no-company-super-admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {
        Route::post('logout', [SuperAdminAuthenticatedSessionController::class, 'destroy'])->name('logout');
        Route::get('dashboard', SuperAdminDashboardController::class)->name('dashboard');
        Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
        Route::get('users', [SuperAdminUserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [SuperAdminUserController::class, 'show'])->name('users.show');
        Route::get('channels', [SuperAdminChannelController::class, 'index'])->name('channels.index');
        Route::post('channels', [SuperAdminChannelController::class, 'store'])->name('channels.store');
        Route::patch('channels/{channel}', [SuperAdminChannelController::class, 'update'])->name('channels.update');
        Route::get('ai-logs', AiUsageLogController::class)->name('ai-logs.index');
        Route::get('ai-usage-logs', AiUsageLogController::class)->name('ai-usage-logs.index');
        Route::get('ai-tester', [AiProviderTestController::class, 'index'])->name('ai-tester.index');
        Route::post('ai-tester', [AiProviderTestController::class, 'store'])->middleware('throttle:ai-chat')->name('ai-tester.store');
        Route::get('settings/ai', [SuperAdminAiSettingsController::class, 'edit'])->name('settings.ai.edit');
        Route::patch('settings/ai', [SuperAdminAiSettingsController::class, 'update'])->name('settings.ai.update');
        Route::get('settings/stripe', [SuperAdminStripeSettingsController::class, 'edit'])->name('settings.stripe.edit');
        Route::post('settings/stripe/sync-plans', [SuperAdminStripeSettingsController::class, 'sync'])->name('settings.stripe.sync-plans');
        Route::post('plans/sync-stripe', [SuperAdminBillingPlanController::class, 'sync'])->name('plans.sync-stripe');
        Route::get('plans', [SuperAdminBillingPlanController::class, 'index'])->name('plans.index');
        Route::get('plans/create', [SuperAdminBillingPlanController::class, 'create'])->name('plans.create');
        Route::post('plans', [SuperAdminBillingPlanController::class, 'store'])->name('plans.store');
        Route::get('plans/{plan}/edit', [SuperAdminBillingPlanController::class, 'edit'])->name('plans.edit');
        Route::patch('plans/{plan}', [SuperAdminBillingPlanController::class, 'update'])->name('plans.update');
        Route::post('plans/{plan}/duplicate', [SuperAdminBillingPlanController::class, 'duplicate'])->name('plans.duplicate');
        Route::post('plans/{plan}/features', [SuperAdminBillingPlanController::class, 'storeFeature'])->name('plans.features.store');
        Route::patch('plans/{plan}/features/{feature}', [SuperAdminBillingPlanController::class, 'updateFeature'])->name('plans.features.update');
        Route::delete('plans/{plan}/features/{feature}', [SuperAdminBillingPlanController::class, 'destroyFeature'])->name('plans.features.destroy');

        Route::get('plan-prices', [SuperAdminBillingPlanPriceController::class, 'index'])->name('plan-prices.index');
        Route::post('plan-prices', [SuperAdminBillingPlanPriceController::class, 'store'])->name('plan-prices.store');
        Route::patch('plan-prices/{planPrice}', [SuperAdminBillingPlanPriceController::class, 'update'])->name('plan-prices.update');
        Route::post('plan-prices/{planPrice}/sync-stripe', [SuperAdminBillingPlanPriceController::class, 'sync'])->name('plan-prices.sync-stripe');

        Route::get('countries', [SuperAdminBillingCountryController::class, 'index'])->name('countries.index');
        Route::post('countries', [SuperAdminBillingCountryController::class, 'store'])->name('countries.store');
        Route::patch('countries/{country}', [SuperAdminBillingCountryController::class, 'update'])->name('countries.update');

        Route::get('billing-settings', [SuperAdminBillingSettingsController::class, 'edit'])->name('billing-settings.edit');
        Route::patch('billing-settings', [SuperAdminBillingSettingsController::class, 'update'])->name('billing-settings.update');

        Route::get('subscriptions', [SuperAdminBillingSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('subscriptions', [SuperAdminBillingSubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::get('subscriptions/{subscription}', [SuperAdminBillingSubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::patch('subscriptions/{subscription}/status', [SuperAdminBillingSubscriptionController::class, 'updateStatus'])->name('subscriptions.status.update');

        Route::get('invoices', [SuperAdminBillingInvoiceController::class, 'index'])->name('invoices.index');
        Route::post('invoices', [SuperAdminBillingInvoiceController::class, 'store'])->name('invoices.store');
        Route::post('invoices/{invoice}/payments', [SuperAdminBillingPaymentController::class, 'store'])->name('invoices.payments.store');

        Route::get('payments', [SuperAdminBillingPaymentController::class, 'index'])->name('payments.index');

        Route::get('stripe-events', [SuperAdminStripeEventController::class, 'index'])->name('stripe-events.index');
        Route::get('stripe-events/{stripeEvent}', [SuperAdminStripeEventController::class, 'show'])->name('stripe-events.show');
        Route::post('stripe-events/{stripeEvent}/retry', [SuperAdminStripeEventController::class, 'retry'])->name('stripe-events.retry');

        Route::get('upgrade-requests', [SuperAdminBillingUpgradeRequestController::class, 'index'])->name('upgrade-requests.index');
        Route::patch('upgrade-requests/{upgradeRequest}', [SuperAdminBillingUpgradeRequestController::class, 'update'])->name('upgrade-requests.update');
    });

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('app.settings.security.edit'),
        'manage' => route('app.settings.security.edit'),
    ]);
})->name('well-known.passkeys');
