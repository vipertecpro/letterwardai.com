<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\CompanySubscription;
use App\Models\Country;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Workspace;
use App\Services\Billing\BillingService;
use App\Services\Billing\BillingSettingsService;
use App\Services\Billing\CountryPricingService;
use App\Services\Billing\StripeBillingPortalService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BillingSettingsController extends Controller
{
    public function edit(
        Request $request,
        WorkspaceProvisioner $workspaces,
        BillingService $billing,
        BillingSettingsService $settings,
        CountryPricingService $pricing,
        StripeBillingPortalService $portal,
    ): Response {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);

        $subscription = $billing->currentSubscription($workspace);
        $country = $pricing->countryForWorkspace($workspace);
        $stripeCustomerId = $portal->customerIdFor($workspace, $subscription);
        $stripeConfigured = $portal->isConfigured() && (bool) $settings->get('enable_stripe_checkout');
        $allowYearly = (bool) $settings->get('enable_yearly_pricing');

        return Inertia::render('settings/billing', [
            'workspace' => $this->workspacePayload($workspace),
            'subscription' => $subscription instanceof CompanySubscription
                ? $this->subscriptionPayload($subscription)
                : null,
            'paymentMethod' => [
                'status' => $this->paymentMethodStatus($subscription, $stripeCustomerId),
                'label' => $this->paymentMethodLabel($subscription, $stripeCustomerId),
            ],
            'stripePortal' => [
                'configured' => $stripeConfigured,
                'available' => $stripeConfigured && is_string($stripeCustomerId) && $stripeCustomerId !== '',
                'message' => $this->stripePortalMessage($stripeConfigured, $stripeCustomerId),
            ],
            'billingOptions' => [
                'yearly_pricing_enabled' => $allowYearly,
                'stripe_checkout_enabled' => $stripeConfigured,
                'manual_billing_enabled' => (bool) $settings->get('enable_manual_billing'),
            ],
            'plans' => $this->planPayloads($country, $stripeConfigured, $allowYearly),
            'invoices' => $workspace->invoices()
                ->latest('issue_date')
                ->latest('id')
                ->limit(12)
                ->get(['id', 'invoice_number', 'provider', 'status', 'currency', 'total_amount', 'hosted_invoice_url', 'invoice_pdf', 'issue_date', 'due_date', 'paid_at'])
                ->map(fn (Invoice $invoice): array => $this->invoicePayload($invoice))
                ->values(),
        ]);
    }

    public function portal(
        Request $request,
        WorkspaceProvisioner $workspaces,
        BillingService $billing,
        StripeBillingPortalService $portal,
    ): SymfonyResponse|RedirectResponse {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);

        try {
            $session = $portal->createSession($workspace, $billing->currentSubscription($workspace));
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'billing' => $exception->getMessage(),
            ]);
        }

        return Inertia::location($session['url']);
    }

    /**
     * @return array{id: int, name: string, status: string, plan_name: string|null, billing_country_code: string|null, billing_currency_code: string|null}
     */
    private function workspacePayload(Workspace $workspace): array
    {
        return [
            'id' => $workspace->id,
            'name' => $workspace->name,
            'status' => $workspace->status,
            'plan_name' => $workspace->plan_name,
            'billing_country_code' => $workspace->billing_country_code,
            'billing_currency_code' => $workspace->billing_currency_code,
        ];
    }

    /**
     * @return array{id: int, plan_name: string, status: string, billing_cycle: string, provider: string, trial_ends_at: mixed, current_period_starts_at: mixed, current_period_ends_at: mixed, cancelled_at: mixed}
     */
    private function subscriptionPayload(CompanySubscription $subscription): array
    {
        return [
            'id' => $subscription->id,
            'plan_name' => $subscription->plan_name_snapshot,
            'status' => $subscription->status,
            'billing_cycle' => $subscription->billing_cycle,
            'provider' => $subscription->provider,
            'trial_ends_at' => $subscription->trial_ends_at,
            'current_period_starts_at' => $subscription->current_period_starts_at,
            'current_period_ends_at' => $subscription->current_period_ends_at,
            'cancelled_at' => $subscription->cancelled_at,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function planPayloads(Country $country, bool $stripeConfigured, bool $allowYearly): array
    {
        return Plan::query()
            ->with(['features', 'prices'])
            ->whereIn('slug', Plan::CUSTOMER_PLAN_SLUGS)
            ->where('is_active', true)
            ->where('is_public', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(function (Plan $plan) use ($country, $stripeConfigured, $allowYearly): array {
                $price = $plan->prices
                    ->first(fn (PlanPrice $planPrice): bool => (int) $planPrice->country_id === (int) $country->id)
                    ?? $plan->prices->first();
                $monthlyStripeReady = is_string($price?->stripe_monthly_price_id) && $price->stripe_monthly_price_id !== '';
                $yearlyStripeReady = $allowYearly && is_string($price?->stripe_yearly_price_id) && $price->stripe_yearly_price_id !== '';
                $currency = $price instanceof PlanPrice ? $price->currency_code : $country->currency_code;
                $currencySymbol = $price instanceof PlanPrice ? $price->currency_symbol : $country->currency_symbol;

                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'slug' => $plan->slug,
                    'description' => $plan->short_description ?: $plan->description,
                    'badge_label' => $plan->badge_label,
                    'price_monthly' => $price?->monthly_amount,
                    'price_yearly' => $allowYearly ? $price?->yearly_amount : null,
                    'currency' => $currency,
                    'currency_symbol' => $currencySymbol,
                    'can_checkout_monthly' => $stripeConfigured && $monthlyStripeReady,
                    'can_checkout_yearly' => $stripeConfigured && $yearlyStripeReady,
                    'limits' => [
                        'max_projects' => $plan->max_projects,
                        'monthly_ai_credits' => $plan->monthly_ai_credits,
                        'max_storage_mb' => $plan->max_storage_mb,
                    ],
                    'features' => $plan->features
                        ->where('is_available', true)
                        ->pluck('label')
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{id: int, invoice_number: string, status: string, provider: string, currency: string, total_amount: int, issue_date: mixed, due_date: mixed, paid_at: mixed, hosted_invoice_url: string|null, invoice_pdf: string|null}
     */
    private function invoicePayload(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'status' => $invoice->status,
            'provider' => $invoice->provider,
            'currency' => $invoice->currency,
            'total_amount' => $invoice->total_amount,
            'issue_date' => $invoice->issue_date,
            'due_date' => $invoice->due_date,
            'paid_at' => $invoice->paid_at,
            'hosted_invoice_url' => $invoice->hosted_invoice_url,
            'invoice_pdf' => $invoice->invoice_pdf,
        ];
    }

    private function paymentMethodStatus(?CompanySubscription $subscription, ?string $stripeCustomerId): string
    {
        if ($subscription?->provider === CompanySubscription::PROVIDER_STRIPE && is_string($stripeCustomerId) && $stripeCustomerId !== '') {
            return 'available';
        }

        if ($subscription?->provider === CompanySubscription::PROVIDER_MANUAL) {
            return 'manual';
        }

        return 'unavailable';
    }

    private function paymentMethodLabel(?CompanySubscription $subscription, ?string $stripeCustomerId): string
    {
        return match ($this->paymentMethodStatus($subscription, $stripeCustomerId)) {
            'available' => 'Managed in Stripe',
            'manual' => 'Manual billing',
            default => 'Not available',
        };
    }

    private function stripePortalMessage(bool $stripeConfigured, ?string $stripeCustomerId): string
    {
        if (! $stripeConfigured) {
            return 'Stripe billing portal is not configured for this workspace.';
        }

        if (! is_string($stripeCustomerId) || $stripeCustomerId === '') {
            return 'A Stripe customer is not attached to this workspace yet.';
        }

        return 'Manage payment method, invoices, and subscription changes in Stripe.';
    }
}
