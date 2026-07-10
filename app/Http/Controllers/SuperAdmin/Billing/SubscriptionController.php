<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Billing\StoreManualSubscriptionRequest;
use App\Http\Requests\SuperAdmin\Billing\UpdateSubscriptionStatusRequest;
use App\Models\AuditLog;
use App\Models\CompanySubscription;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Workspace;
use App\Services\AuditLogService;
use App\Services\Billing\BillingService;
use App\Services\Billing\PlanSnapshotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/subscriptions/index', [
            'subscriptions' => CompanySubscription::with(['workspace:id,name,company_email', 'plan:id,name'])
                ->latest()
                ->paginate(20),
            'companies' => Workspace::orderBy('name')->get(['id', 'name']),
            'plans' => Plan::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'planPrices' => PlanPrice::with(['plan:id,name', 'country:id,name,iso2'])
                ->where('is_active', true)
                ->orderBy('plan_id')
                ->get(),
        ]);
    }

    public function show(Request $request, CompanySubscription $subscription): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/subscriptions/show', [
            'subscription' => $subscription->load(['workspace', 'plan', 'planPrice.country', 'invoices', 'paymentRecords']),
        ]);
    }

    public function store(
        StoreManualSubscriptionRequest $request,
        BillingService $billing,
        PlanSnapshotService $snapshots,
        AuditLogService $audit,
    ): RedirectResponse {
        $validated = $request->validated();
        $plan = Plan::findOrFail((int) $validated['plan_id']);
        $workspace = Workspace::findOrFail((int) $validated['workspace_id']);
        $planPriceId = $request->integer('plan_price_id');
        $planPrice = $planPriceId > 0 ? PlanPrice::find($planPriceId) : null;
        $planPriceCountryCode = $planPrice instanceof PlanPrice ? $planPrice->countryCode() : null;
        $planPriceCurrencyCode = $planPrice instanceof PlanPrice ? $planPrice->currency_code : null;

        $subscription = CompanySubscription::create([
            'workspace_id' => $workspace->id,
            ...$snapshots->subscriptionAttributes($plan, $planPrice, $validated['billing_cycle']),
            'status' => $validated['status'],
            'billing_cycle' => $validated['billing_cycle'],
            'billing_country_code' => $validated['billing_country_code'] ?? $planPriceCountryCode ?? $workspace->billing_country_code,
            'country_code' => $validated['billing_country_code'] ?? $planPriceCountryCode ?? $workspace->billing_country_code,
            'currency_code' => $validated['currency_code'] ?? $planPriceCurrencyCode ?? $workspace->billing_currency_code,
            'provider' => CompanySubscription::PROVIDER_MANUAL,
            'starts_at' => $validated['starts_at'] ?? now(),
            'trial_ends_at' => $validated['trial_ends_at'] ?? null,
            'current_period_starts_at' => $validated['current_period_starts_at'] ?? now(),
            'current_period_ends_at' => $validated['current_period_ends_at'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($subscription->allowsPaidUsage()) {
            $billing->applyPlanToWorkspace($workspace, $plan);
        }

        $audit->record(AuditLog::MANUAL_SUBSCRIPTION_CREATED, $workspace, $request->user(), $subscription, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Manual subscription created.']);
    }

    public function updateStatus(
        UpdateSubscriptionStatusRequest $request,
        CompanySubscription $subscription,
        BillingService $billing,
        AuditLogService $audit,
    ): RedirectResponse {
        $validated = $request->validated();

        $subscription->update([
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? $subscription->notes,
            'suspended_at' => $validated['status'] === CompanySubscription::STATUS_SUSPENDED ? now() : $subscription->suspended_at,
            'cancelled_at' => $validated['status'] === CompanySubscription::STATUS_CANCELLED ? now() : $subscription->cancelled_at,
        ]);

        if ($subscription->allowsPaidUsage() && $subscription->plan instanceof Plan) {
            $billing->applyPlanToWorkspace($subscription->workspace, $subscription->plan);
        }

        $audit->record(
            $subscription->status === CompanySubscription::STATUS_SUSPENDED ? AuditLog::SUBSCRIPTION_SUSPENDED : AuditLog::SUBSCRIPTION_REACTIVATED,
            $subscription->workspace,
            $request->user(),
            $subscription,
            request: $request,
        );

        return back()->with('toast', ['type' => 'success', 'message' => 'Subscription updated.']);
    }
}
