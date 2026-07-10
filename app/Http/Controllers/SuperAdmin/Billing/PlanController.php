<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Billing\StorePlanFeatureRequest;
use App\Http\Requests\SuperAdmin\Billing\StorePlanRequest;
use App\Http\Requests\SuperAdmin\Billing\UpdatePlanFeatureRequest;
use App\Http\Requests\SuperAdmin\Billing\UpdatePlanRequest;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Services\AuditLogService;
use App\Services\Billing\StripePlanSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/plans/index', [
            'plans' => Plan::query()
                ->withCount(['subscriptions', 'prices', 'features'])
                ->when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request): void {
                    $search = '%'.$request->string('search')->toString().'%';
                    $query->where('name', 'like', $search)->orWhere('slug', 'like', $search);
                }))
                ->when($request->query('active') !== null, fn ($query) => $query->where('is_active', $request->boolean('active')))
                ->when($request->query('public') !== null, fn ($query) => $query->where('is_public', $request->boolean('public')))
                ->when($request->query('custom') !== null, fn ($query) => $query->where('is_custom', $request->boolean('custom')))
                ->orderBy('display_order')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
            'filters' => $request->only(['search', 'active', 'public', 'custom']),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/plans/create');
    }

    public function store(StorePlanRequest $request, AuditLogService $audit): RedirectResponse
    {
        $plan = Plan::create($request->validated());
        $audit->record('billing.plan_created', user: $request->user(), entity: $plan, request: $request);

        return redirect()->route('super-admin.plans.edit', $plan)->with('toast', ['type' => 'success', 'message' => 'Plan created.']);
    }

    public function edit(Request $request, Plan $plan): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/plans/edit', [
            'plan' => $plan->load(['features', 'prices.country'])->loadCount('subscriptions'),
        ]);
    }

    public function update(UpdatePlanRequest $request, Plan $plan, AuditLogService $audit): RedirectResponse
    {
        $plan->update($request->validated());
        $audit->record('billing.plan_updated', user: $request->user(), entity: $plan, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Plan updated.']);
    }

    public function sync(Request $request, StripePlanSyncService $sync): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $plan = $request->integer('plan_id') > 0 ? Plan::find($request->integer('plan_id')) : null;
        $messages = $sync->sync(plan: $plan);

        return back()->with('toast', ['type' => 'success', 'message' => implode(' ', $messages) ?: 'No plans needed syncing.']);
    }

    public function duplicate(Request $request, Plan $plan, AuditLogService $audit): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $copy = $plan->replicate(['stripe_product_id', 'stripe_monthly_price_id', 'stripe_yearly_price_id']);
        $copy->name = $plan->name.' Copy';
        $copy->slug = Str::slug($copy->name.' '.Str::random(4));
        $copy->is_active = false;
        $copy->is_public = false;
        $copy->save();

        foreach ($plan->features as $feature) {
            $copy->features()->create($feature->only(['label', 'description', 'is_highlighted', 'is_available', 'display_order']));
        }

        $audit->record('billing.plan_duplicated', user: $request->user(), entity: $copy, metadata: ['source_plan_id' => $plan->id], request: $request);

        return redirect()->route('super-admin.plans.edit', $copy)->with('toast', ['type' => 'success', 'message' => 'Plan duplicated.']);
    }

    public function storeFeature(StorePlanFeatureRequest $request, Plan $plan, AuditLogService $audit): RedirectResponse
    {
        $feature = $plan->features()->create($request->validated());
        $audit->record('billing.plan_feature_created', user: $request->user(), entity: $feature, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Feature added.']);
    }

    public function updateFeature(
        UpdatePlanFeatureRequest $request,
        Plan $plan,
        PlanFeature $feature,
        AuditLogService $audit,
    ): RedirectResponse {
        abort_unless($feature->plan_id === $plan->id, 404);

        $feature->update($request->validated());
        $audit->record('billing.plan_feature_updated', user: $request->user(), entity: $feature, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Feature updated.']);
    }

    public function destroyFeature(Request $request, Plan $plan, PlanFeature $feature, AuditLogService $audit): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_unless($feature->plan_id === $plan->id, 404);

        $audit->record('billing.plan_feature_deleted', user: $request->user(), entity: $feature, request: $request);
        $feature->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Feature deleted.']);
    }
}
