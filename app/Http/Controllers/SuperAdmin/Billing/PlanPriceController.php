<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Billing\StorePlanPriceRequest;
use App\Http\Requests\SuperAdmin\Billing\UpdatePlanPriceRequest;
use App\Models\Country;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\AuditLogService;
use App\Services\Billing\StripePlanSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlanPriceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/plan-prices/index', [
            'prices' => PlanPrice::query()
                ->with(['plan:id,name,slug,is_active,is_custom', 'country:id,name,iso2,currency_code'])
                ->when($request->filled('plan'), fn ($query) => $query->where('plan_id', $request->integer('plan')))
                ->when($request->filled('country'), fn ($query) => $query->where('country_id', $request->integer('country')))
                ->when($request->filled('currency'), fn ($query) => $query->where('currency_code', strtoupper((string) $request->query('currency'))))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'plans' => Plan::orderBy('display_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'countries' => Country::orderBy('display_order')->orderBy('name')->get(['id', 'name', 'iso2', 'currency_code', 'currency_symbol']),
            'filters' => $request->only(['plan', 'country', 'currency']),
        ]);
    }

    public function store(StorePlanPriceRequest $request, AuditLogService $audit): RedirectResponse
    {
        $planPrice = PlanPrice::create($request->validated());

        $audit->record('billing.plan_price_created', user: $request->user(), entity: $planPrice, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Plan price created.']);
    }

    public function update(UpdatePlanPriceRequest $request, PlanPrice $planPrice, AuditLogService $audit): RedirectResponse
    {
        $validated = $request->validated();
        $priceChanged = $planPrice->currency_code !== $validated['currency_code']
            || $planPrice->monthly_amount !== (int) $validated['monthly_amount']
            || $planPrice->yearly_amount !== ($validated['yearly_amount'] !== null ? (int) $validated['yearly_amount'] : null);

        if ($priceChanged && ($planPrice->stripe_monthly_price_id || $planPrice->stripe_yearly_price_id)) {
            $metadata = $planPrice->getAttribute('metadata');
            $metadata = is_array($metadata) ? $metadata : [];
            $previousStripePrices = data_get($metadata, 'previous_stripe_prices');
            $previousStripePrices = is_array($previousStripePrices) ? $previousStripePrices : [];

            $validated['metadata'] = array_replace($metadata, [
                'previous_stripe_prices' => [
                    ...$previousStripePrices,
                    [
                        'stripe_monthly_price_id' => $planPrice->stripe_monthly_price_id,
                        'stripe_yearly_price_id' => $planPrice->stripe_yearly_price_id,
                        'monthly_amount' => $planPrice->monthly_amount,
                        'yearly_amount' => $planPrice->yearly_amount,
                        'currency_code' => $planPrice->currency_code,
                        'replaced_at' => now()->toISOString(),
                    ],
                ],
            ]);
            $validated['stripe_monthly_price_id'] = null;
            $validated['stripe_yearly_price_id'] = null;
            $validated['stripe_monthly_price_active'] = false;
            $validated['stripe_yearly_price_active'] = false;
        }

        $planPrice->update($validated);

        $audit->record('billing.plan_price_updated', user: $request->user(), entity: $planPrice, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Plan price updated.']);
    }

    public function sync(Request $request, PlanPrice $planPrice, StripePlanSyncService $sync): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $messages = $sync->sync(planPrice: $planPrice);

        return back()->with('toast', ['type' => 'success', 'message' => implode(' ', $messages) ?: 'No Stripe price changes were needed.']);
    }
}
