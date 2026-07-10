<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\PlanPrice;

class PlanSnapshotService
{
    /**
     * @return array<string, mixed>
     */
    public function subscriptionAttributes(Plan $plan, ?PlanPrice $planPrice = null, string $billingCycle = 'monthly'): array
    {
        $countryCode = $planPrice instanceof PlanPrice ? $planPrice->countryCode() : null;
        $currencyCode = $planPrice instanceof PlanPrice ? $planPrice->currency_code : $plan->currency;
        $currencySymbol = $planPrice instanceof PlanPrice ? $planPrice->currency_symbol : null;
        $amount = $billingCycle === 'yearly'
            ? $planPrice?->yearly_amount
            : $planPrice?->monthly_amount;

        return [
            'plan_id' => $plan->id,
            'plan_price_id' => $planPrice?->id,
            'plan_name_snapshot' => $plan->name,
            'price_snapshot' => $amount,
            'currency_code' => $currencyCode,
            'currency_symbol' => $currencySymbol,
            'billing_country_code' => $countryCode,
            'country_code' => $countryCode,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(Plan $plan, ?PlanPrice $planPrice, string $billingCycle): array
    {
        return [
            'plan_id' => (string) $plan->id,
            'plan_slug' => $plan->slug,
            'plan_price_id' => $planPrice instanceof PlanPrice ? (string) $planPrice->id : null,
            'country_code' => $planPrice instanceof PlanPrice ? $planPrice->countryCode() : null,
            'currency_code' => $planPrice?->currency_code,
            'billing_cycle' => $billingCycle,
            'price_snapshot' => $billingCycle === 'yearly' ? $planPrice?->yearly_amount : $planPrice?->monthly_amount,
        ];
    }
}
