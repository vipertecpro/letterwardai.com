<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\AuditLogService;

class StripePlanSyncService
{
    public function __construct(
        private StripeClientFactory $stripe,
        private AuditLogService $audit,
        private CountryPricingService $pricing,
    ) {}

    /**
     * @return array<int, string>
     */
    public function sync(?Plan $plan = null, ?PlanPrice $planPrice = null): array
    {
        $messages = [];
        $client = $this->stripe->make();

        $query = PlanPrice::query()
            ->with(['plan', 'country'])
            ->where('is_active', true)
            ->where('is_public', true)
            ->orderBy('id');

        if ($plan instanceof Plan) {
            $query->whereBelongsTo($plan);
        }

        if ($planPrice instanceof PlanPrice) {
            $query->whereKey($planPrice->id);
        }

        $query->each(function (PlanPrice $planPrice) use ($client, &$messages): void {
            $plan = $planPrice->plan;

            if (! $plan->is_active || ! $plan->is_public || $plan->is_custom) {
                return;
            }

            $product = $plan->stripe_product_id
                ? $client->products->update($plan->stripe_product_id, [
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'active' => $plan->is_active,
                    'metadata' => ['plan_id' => (string) $plan->id, 'plan_slug' => $plan->slug],
                ])
                : $client->products->create([
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'active' => $plan->is_active,
                    'metadata' => ['plan_id' => (string) $plan->id, 'plan_slug' => $plan->slug],
                ]);

            $plan->forceFill(['stripe_product_id' => $product->id])->save();

            if (! $planPrice->stripe_monthly_price_id) {
                $price = $this->createPrice($client, $plan, $planPrice, 'monthly', $product->id);
                $planPrice->forceFill([
                    'stripe_monthly_price_id' => $price->id,
                    'stripe_monthly_price_active' => true,
                ])->save();
            }

            if ($planPrice->yearly_amount !== null && ! $planPrice->stripe_yearly_price_id) {
                $price = $this->createPrice($client, $plan, $planPrice, 'yearly', $product->id);
                $planPrice->forceFill([
                    'stripe_yearly_price_id' => $price->id,
                    'stripe_yearly_price_active' => true,
                ])->save();
            }

            $messages[] = "Synced {$plan->name} {$planPrice->currency_code}.";
            $this->audit->record('billing.plan_price_synced', entity: $planPrice);
        });

        return $messages;
    }

    private function createPrice(mixed $client, Plan $plan, PlanPrice $planPrice, string $billingCycle, string $productId): mixed
    {
        $amount = $billingCycle === 'yearly' ? $planPrice->yearly_amount : $planPrice->monthly_amount;
        $interval = $billingCycle === 'yearly' ? 'year' : 'month';

        return $client->prices->create([
            'product' => $productId,
            'currency' => strtolower($planPrice->currency_code),
            'unit_amount' => $this->pricing->minorAmount((int) $amount, $planPrice->currency_code),
            'recurring' => ['interval' => $interval],
            'lookup_key' => "plan_{$plan->id}_price_{$planPrice->id}_{$billingCycle}_{$planPrice->currency_code}_{$amount}",
            'metadata' => [
                'plan_id' => (string) $plan->id,
                'plan_price_id' => (string) $planPrice->id,
                'plan_slug' => $plan->slug,
                'currency_code' => $planPrice->currency_code,
                'country_code' => $planPrice->country?->iso2,
                'billing_cycle' => $billingCycle,
            ],
        ]);
    }
}
