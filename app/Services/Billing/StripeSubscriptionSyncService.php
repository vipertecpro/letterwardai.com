<?php

namespace App\Services\Billing;

use App\Models\CompanySubscription;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Workspace;
use Illuminate\Support\Carbon;
use RuntimeException;

class StripeSubscriptionSyncService
{
    public function __construct(
        private StripeClientFactory $stripe,
        private BillingService $billing,
    ) {}

    public function syncKnownSubscriptions(): int
    {
        $count = 0;
        $client = $this->stripe->make();

        CompanySubscription::query()
            ->where('provider', CompanySubscription::PROVIDER_STRIPE)
            ->whereNotNull('stripe_subscription_id')
            ->each(function (CompanySubscription $subscription) use ($client, &$count): void {
                $stripeSubscription = $client->subscriptions->retrieve($subscription->stripe_subscription_id);
                $this->syncFromStripeArray($stripeSubscription->toArray());
                $count++;
            });

        return $count;
    }

    /**
     * @param  array<string, mixed>  $stripeSubscription
     */
    public function syncFromStripeArray(array $stripeSubscription): ?CompanySubscription
    {
        $stripeSubscriptionId = data_get($stripeSubscription, 'id');

        if (! is_string($stripeSubscriptionId) || $stripeSubscriptionId === '') {
            return null;
        }

        $priceId = data_get($stripeSubscription, 'items.data.0.price.id');
        $planPrice = null;

        if (is_string($priceId)) {
            $planPrice = PlanPrice::where('stripe_monthly_price_id', $priceId)
                ->orWhere('stripe_yearly_price_id', $priceId)
                ->first();
        }

        $plan = $planPrice instanceof PlanPrice ? $planPrice->plan : null;

        if (! $plan instanceof Plan && is_string($priceId)) {
            $plan = Plan::where('stripe_monthly_price_id', $priceId)
                ->orWhere('stripe_yearly_price_id', $priceId)
                ->first();
        }

        $workspace = $this->workspaceFromStripePayload($stripeSubscription);

        if (! $workspace instanceof Workspace) {
            $workspace = CompanySubscription::where('stripe_subscription_id', $stripeSubscriptionId)->first()?->workspace;
        }

        if (! $workspace instanceof Workspace) {
            throw new RuntimeException('Unable to resolve workspace for Stripe subscription.');
        }

        if (is_string($priceId) && ! $plan instanceof Plan) {
            throw new RuntimeException('Unable to resolve plan for Stripe subscription price.');
        }

        $status = $this->mapStatus((string) data_get($stripeSubscription, 'status', CompanySubscription::STATUS_INCOMPLETE));
        $subscription = CompanySubscription::updateOrCreate(
            ['stripe_subscription_id' => $stripeSubscriptionId],
            [
                'workspace_id' => $workspace->id,
                'plan_id' => $plan?->id,
                'plan_price_id' => $planPrice?->id,
                'plan_name_snapshot' => $plan instanceof Plan ? $plan->name : $workspace->plan_name,
                'price_snapshot' => is_numeric(data_get($stripeSubscription, 'metadata.price_snapshot')) ? (int) data_get($stripeSubscription, 'metadata.price_snapshot') : $planPrice?->monthly_amount,
                'status' => $status,
                'billing_cycle' => data_get($stripeSubscription, 'metadata.billing_cycle', 'monthly'),
                'country_code' => data_get($stripeSubscription, 'metadata.country_code'),
                'currency_code' => data_get($stripeSubscription, 'metadata.currency_code') ?: $planPrice?->currency_code,
                'currency_symbol' => data_get($stripeSubscription, 'metadata.currency_symbol') ?: $planPrice?->currency_symbol,
                'billing_country_code' => data_get($stripeSubscription, 'metadata.country_code'),
                'provider' => CompanySubscription::PROVIDER_STRIPE,
                'stripe_customer_id' => data_get($stripeSubscription, 'customer'),
                'stripe_price_id' => $priceId,
                'starts_at' => $this->timestamp(data_get($stripeSubscription, 'start_date')),
                'trial_ends_at' => $this->timestamp(data_get($stripeSubscription, 'trial_end')),
                'current_period_starts_at' => $this->timestamp(data_get($stripeSubscription, 'current_period_start')),
                'current_period_ends_at' => $this->timestamp(data_get($stripeSubscription, 'current_period_end')),
                'cancelled_at' => $this->timestamp(data_get($stripeSubscription, 'canceled_at')),
                'metadata' => data_get($stripeSubscription, 'metadata'),
            ],
        );

        if ($plan instanceof Plan && in_array($status, [CompanySubscription::STATUS_ACTIVE, CompanySubscription::STATUS_TRIALING], true)) {
            $this->billing->applyPlanToWorkspace($workspace, $plan);
        }

        return $subscription;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function workspaceFromStripePayload(array $payload): ?Workspace
    {
        $workspaceId = data_get($payload, 'metadata.workspace_id');

        if (is_numeric($workspaceId)) {
            return Workspace::find((int) $workspaceId);
        }

        $customerId = data_get($payload, 'customer');

        return is_string($customerId) ? Workspace::where('stripe_customer_id', $customerId)->first() : null;
    }

    private function mapStatus(string $status): string
    {
        return match ($status) {
            'trialing' => CompanySubscription::STATUS_TRIALING,
            'active' => CompanySubscription::STATUS_ACTIVE,
            'past_due' => CompanySubscription::STATUS_PAST_DUE,
            'unpaid' => CompanySubscription::STATUS_UNPAID,
            'canceled' => CompanySubscription::STATUS_CANCELLED,
            'incomplete_expired' => CompanySubscription::STATUS_EXPIRED,
            'paused' => CompanySubscription::STATUS_SUSPENDED,
            default => CompanySubscription::STATUS_INCOMPLETE,
        };
    }

    private function timestamp(mixed $timestamp): ?Carbon
    {
        return is_numeric($timestamp) ? Carbon::createFromTimestamp((int) $timestamp) : null;
    }
}
