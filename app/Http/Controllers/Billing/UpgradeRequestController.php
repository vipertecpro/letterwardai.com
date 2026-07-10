<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\StoreUpgradeRequest;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\UpgradeRequest;
use App\Services\AuditLogService;
use App\Services\Billing\BillingService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\RedirectResponse;

class UpgradeRequestController extends Controller
{
    public function store(
        StoreUpgradeRequest $request,
        WorkspaceProvisioner $workspaces,
        BillingService $billing,
        AuditLogService $audit,
    ): RedirectResponse {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);

        $validated = $request->validated();
        $requestedPlan = isset($validated['requested_plan_id'])
            ? Plan::find((int) $validated['requested_plan_id'])
            : null;
        $currentSubscription = $billing->currentSubscription($workspace);
        $requestedPlanName = $requestedPlan instanceof Plan
            ? $requestedPlan->name
            : ($validated['requested_plan_name'] ?? null);

        $upgradeRequest = UpgradeRequest::create([
            'workspace_id' => $workspace->id,
            'requested_by' => $request->user()->id,
            'current_plan_id' => $currentSubscription?->plan_id,
            'requested_plan_id' => $requestedPlan?->id,
            'requested_plan_name' => $requestedPlanName,
            'message' => $validated['message'] ?? null,
        ]);

        $audit->record(AuditLog::UPGRADE_REQUESTED, $workspace, $request->user(), $upgradeRequest, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Plan request sent to the Letterward AI team.']);
    }
}
