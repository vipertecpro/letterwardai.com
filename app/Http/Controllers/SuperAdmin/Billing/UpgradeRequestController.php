<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Billing\UpdateUpgradeRequestStatusRequest;
use App\Models\UpgradeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UpgradeRequestController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/upgrade-requests/index', [
            'upgradeRequests' => UpgradeRequest::with(['workspace:id,name,company_email', 'requester:id,name,email', 'currentPlan:id,name', 'requestedPlan:id,name'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function update(UpdateUpgradeRequestStatusRequest $request, UpgradeRequest $upgradeRequest): RedirectResponse
    {
        $upgradeRequest->update($request->validated());

        return back()->with('toast', ['type' => 'success', 'message' => 'Upgrade request updated.']);
    }
}
