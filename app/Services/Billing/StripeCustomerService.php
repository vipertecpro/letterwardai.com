<?php

namespace App\Services\Billing;

use App\Models\Workspace;

class StripeCustomerService
{
    public function __construct(private StripeClientFactory $stripe) {}

    public function ensureCustomer(Workspace $workspace): string
    {
        if (is_string($workspace->stripe_customer_id) && $workspace->stripe_customer_id !== '') {
            return $workspace->stripe_customer_id;
        }

        $customer = $this->stripe->make()->customers->create([
            'name' => $workspace->billing_name ?? $workspace->name,
            'email' => $workspace->billing_email ?? $workspace->company_email,
            'metadata' => [
                'workspace_id' => (string) $workspace->id,
                'workspace_slug' => $workspace->slug,
            ],
        ]);

        $workspace->forceFill(['stripe_customer_id' => $customer->id])->save();

        return $customer->id;
    }
}
