<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Billing\UpdateBillingSettingsRequest;
use App\Models\Country;
use App\Services\AuditLogService;
use App\Services\Billing\BillingSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingSettingsController extends Controller
{
    public function edit(Request $request, BillingSettingsService $settings): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/settings', [
            'billingSettings' => $settings->all(),
            'countries' => Country::query()
                ->orderBy('display_order')
                ->orderBy('name')
                ->get(['id', 'name', 'iso2', 'currency_code', 'currency_symbol']),
        ]);
    }

    public function update(
        UpdateBillingSettingsRequest $request,
        BillingSettingsService $settings,
        AuditLogService $audit,
    ): RedirectResponse {
        $settings->update($request->validated());
        $audit->record('billing.settings_updated', user: $request->user(), metadata: $request->validated(), request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Billing settings updated.']);
    }
}
