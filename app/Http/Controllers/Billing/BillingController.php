<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Billing\BillingService;
use App\Services\Billing\CountryPricingService;
use App\Services\UsageTrackingService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function __invoke(
        Request $request,
        WorkspaceProvisioner $workspaces,
        BillingService $billing,
        CountryPricingService $pricing,
        UsageTrackingService $usage,
    ): Response {
        $workspace = $workspaces->ensureFor($request->user());
        $canManageBilling = $request->user()->isCompanyAdminFor($workspace);

        $subscription = $canManageBilling ? $billing->currentSubscription($workspace) : null;
        $country = $pricing->countryForWorkspace($workspace);

        return Inertia::render('billing/index', [
            'canManageBilling' => $canManageBilling,
            'workspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'status' => $workspace->status,
                'plan_name' => $workspace->plan_name,
                'billing_country_code' => $workspace->billing_country_code ?: $country->iso2,
                'billing_currency_code' => $workspace->billing_currency_code ?: $country->currency_code,
                'can_manage_billing' => $canManageBilling,
                'can_view_usage' => $canManageBilling,
            ],
            'subscription' => $subscription ? [
                'id' => $subscription->id,
                'plan_name' => $subscription->plan_name_snapshot,
                'status' => $subscription->status,
                'billing_cycle' => $subscription->billing_cycle,
                'country_code' => $subscription->country_code,
                'currency_code' => $subscription->currency_code,
                'provider' => $subscription->provider,
                'trial_ends_at' => $subscription->trial_ends_at,
                'current_period_starts_at' => $subscription->current_period_starts_at,
                'current_period_ends_at' => $subscription->current_period_ends_at,
            ] : null,
            'usage' => $canManageBilling ? $usage->companySummary($workspace) : null,
            'countries' => $canManageBilling ? $pricing->countryOptions() : [],
            'plans' => $canManageBilling ? Plan::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get()
                ->map(function (Plan $plan) use ($pricing, $country): array {
                    $planPrice = $plan->is_custom ? null : $pricing->priceForPlan($plan, $country);

                    return [
                        'id' => $plan->id,
                        'name' => $plan->name,
                        'slug' => $plan->slug,
                        'description' => $plan->description,
                        'price_monthly' => $planPrice instanceof PlanPrice ? $planPrice->monthly_amount : null,
                        'currency' => $planPrice instanceof PlanPrice ? $planPrice->currency_code : $country->currency_code,
                        'currency_symbol' => $planPrice instanceof PlanPrice ? $planPrice->currency_symbol : $country->currency_symbol,
                        'is_custom' => $plan->is_custom,
                        'limits' => [
                            'max_users' => $plan->max_users,
                            'max_projects' => $plan->max_projects,
                            'monthly_ai_credits' => $plan->monthly_ai_credits,
                            'max_storage_mb' => $plan->max_storage_mb,
                        ],
                        'can_checkout' => ! $plan->is_custom && $planPrice instanceof PlanPrice && $planPrice->stripe_monthly_price_id !== null,
                    ];
                }) : [],
            'invoices' => $canManageBilling ? $workspace->invoices()
                ->latest()
                ->limit(15)
                ->get(['id', 'invoice_number', 'provider', 'status', 'currency', 'total_amount', 'hosted_invoice_url', 'invoice_pdf', 'due_date', 'paid_at', 'created_at']) : [],
            'payments' => $canManageBilling ? $workspace->paymentRecords()
                ->latest()
                ->limit(15)
                ->get(['id', 'provider', 'amount', 'currency', 'payment_method', 'transaction_reference', 'payment_date', 'status', 'created_at']) : [],
        ]);
    }
}
