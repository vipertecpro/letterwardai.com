<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Models\Workspace;
use RuntimeException;

class StripeCheckoutService
{
    public function __construct(
        private StripeClientFactory $stripe,
        private StripeCustomerService $customers,
    ) {}

    /**
     * @return array{id: string, url: string}
     */
    public function createCheckoutSession(Workspace $workspace, Plan $plan, User $user, PlanPrice $planPrice, string $billingCycle = 'monthly'): array
    {
        $stripePriceId = $billingCycle === 'yearly' ? $planPrice->stripe_yearly_price_id : $planPrice->stripe_monthly_price_id;

        if (! is_string($stripePriceId) || $stripePriceId === '') {
            throw new RuntimeException('Pricing for this country is not configured yet. Please contact support.');
        }

        $countryCode = $planPrice->countryCode() ?? $workspace->billing_country_code ?? $workspace->country_code;

        $session = $this->stripe->make()->checkout->sessions->create([
            'mode' => 'subscription',
            'customer' => $this->customers->ensureCustomer($workspace),
            'line_items' => [
                [
                    'price' => $stripePriceId,
                    'quantity' => 1,
                ],
            ],
            'success_url' => route('app.billing.success', [], true).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('app.billing.cancelled', [], true),
            'metadata' => [
                'workspace_id' => (string) $workspace->id,
                'plan_id' => (string) $plan->id,
                'plan_price_id' => (string) $planPrice->id,
                'user_id' => (string) $user->id,
                'country_code' => $countryCode,
                'currency_code' => $planPrice->currency_code,
                'currency_symbol' => $planPrice->currency_symbol,
                'billing_cycle' => $billingCycle,
                'price_snapshot' => (string) ($billingCycle === 'yearly' ? $planPrice->yearly_amount : $planPrice->monthly_amount),
            ],
            'subscription_data' => [
                'metadata' => [
                    'workspace_id' => (string) $workspace->id,
                    'plan_id' => (string) $plan->id,
                    'plan_price_id' => (string) $planPrice->id,
                    'user_id' => (string) $user->id,
                    'country_code' => $countryCode,
                    'currency_code' => $planPrice->currency_code,
                    'currency_symbol' => $planPrice->currency_symbol,
                    'billing_cycle' => $billingCycle,
                    'price_snapshot' => (string) ($billingCycle === 'yearly' ? $planPrice->yearly_amount : $planPrice->monthly_amount),
                ],
            ],
        ]);

        return [
            'id' => $session->id,
            'url' => $session->url,
        ];
    }
}
