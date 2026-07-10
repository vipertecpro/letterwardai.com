<?php

namespace App\Services\Billing;

use App\Models\CompanySubscription;
use App\Models\Workspace;
use RuntimeException;

class StripeBillingPortalService
{
    public function __construct(private StripeClientFactory $stripe) {}

    public function isConfigured(): bool
    {
        $secret = config('services.stripe.secret_key');

        return is_string($secret) && $secret !== '';
    }

    public function customerIdFor(Workspace $workspace, ?CompanySubscription $subscription = null): ?string
    {
        if (is_string($workspace->stripe_customer_id) && $workspace->stripe_customer_id !== '') {
            return $workspace->stripe_customer_id;
        }

        if (is_string($subscription?->stripe_customer_id) && $subscription->stripe_customer_id !== '') {
            return $subscription->stripe_customer_id;
        }

        return null;
    }

    /**
     * @return array{id: string, url: string}
     */
    public function createSession(Workspace $workspace, ?CompanySubscription $subscription = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Stripe billing portal is not configured.');
        }

        $customerId = $this->customerIdFor($workspace, $subscription);

        if (! is_string($customerId) || $customerId === '') {
            throw new RuntimeException('No Stripe customer is attached to this workspace yet.');
        }

        $session = $this->stripe->make()->billingPortal->sessions->create([
            'customer' => $customerId,
            'return_url' => route('app.settings.billing.edit', [], true),
        ]);

        return [
            'id' => $session->id,
            'url' => $session->url,
        ];
    }
}
