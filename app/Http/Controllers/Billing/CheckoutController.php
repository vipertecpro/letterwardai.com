<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\AuditLogService;
use App\Services\Billing\BillingSettingsService;
use App\Services\Billing\CountryPricingService;
use App\Services\Billing\StripeCheckoutService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class CheckoutController extends Controller
{
    public function __invoke(
        Request $request,
        Plan $plan,
        WorkspaceProvisioner $workspaces,
        StripeCheckoutService $checkout,
        AuditLogService $audit,
        CountryPricingService $pricing,
        BillingSettingsService $settings,
    ): Response {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);
        abort_unless($workspace->isActive(), 403, 'Your company workspace is inactive. Please contact support.');
        abort_if(! $settings->get('enable_stripe_checkout'), 422, 'Stripe checkout is not enabled.');
        abort_if(! $plan->is_active || ! $plan->is_public || $plan->is_custom, 422, 'This plan is not available for Stripe checkout.');

        $country = $pricing->countryForCode($request->string('country')->upper()->toString() ?: $workspace->billing_country_code ?: $workspace->country_code);
        $billingCycle = $request->string('billing_cycle')->lower()->toString() === 'yearly' ? 'yearly' : 'monthly';
        $planPrice = $request->integer('plan_price_id') > 0
            ? PlanPrice::whereBelongsTo($plan)->find($request->integer('plan_price_id'))
            : $pricing->priceForPlan($plan, $country);

        abort_if(
            $planPrice === null || ! $planPrice->is_active || ! $planPrice->is_public,
            422,
            'Pricing for this plan is unavailable for checkout. Please contact support.',
        );

        $stripePriceId = $billingCycle === 'yearly' ? $planPrice->stripe_yearly_price_id : $planPrice->stripe_monthly_price_id;

        abort_if(! is_string($stripePriceId) || $stripePriceId === '', 422, 'Pricing for this plan is unavailable for checkout. Please contact support.');

        $session = $checkout->createCheckoutSession($workspace, $plan, $request->user(), $planPrice, $billingCycle);
        $audit->record(AuditLog::STRIPE_CHECKOUT_STARTED, $workspace, $request->user(), $plan, [
            'stripe_checkout_session_id' => $session['id'],
            'plan_price_id' => $planPrice->id,
            'country_code' => $country->iso2,
            'currency_code' => $planPrice->currency_code,
            'billing_cycle' => $billingCycle,
        ], $request);

        return Inertia::location($session['url']);
    }
}
