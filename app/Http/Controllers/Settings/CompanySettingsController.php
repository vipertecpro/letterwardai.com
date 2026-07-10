<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\CompanySettingsUpdateRequest;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use App\Services\Billing\CountryPricingService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanySettingsController extends Controller
{
    public function edit(Request $request, WorkspaceProvisioner $workspaces, CountryPricingService $pricing): Response
    {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);
        $canManageCompanySettings = $request->user()->isCompanyAdminFor($workspace);

        return Inertia::render('settings/company', [
            'workspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'company_email' => $workspace->company_email,
                'company_phone' => $workspace->company_phone,
                'company_website' => $workspace->company_website,
                'country_code' => $workspace->country_code,
                'currency_code' => $workspace->currency_code,
                'billing_country_code' => $workspace->billing_country_code,
                'billing_currency_code' => $workspace->billing_currency_code,
                'status' => $workspace->status,
                'can_manage_billing' => $canManageCompanySettings,
                'can_view_usage' => $canManageCompanySettings,
            ],
            'countries' => $pricing->countryOptions(),
            'canManageCompanySettings' => $canManageCompanySettings,
        ]);
    }

    public function update(
        CompanySettingsUpdateRequest $request,
        WorkspaceProvisioner $workspaces,
        AuditLogService $audit,
        CountryPricingService $pricing,
    ): RedirectResponse {
        $workspace = $workspaces->ensureFor($request->user());
        $data = $request->validated();
        $country = $pricing->countryForCode($data['country_code'] ?? null);
        $billingCountry = $pricing->countryForCode($data['billing_country_code'] ?? $country->iso2);

        $workspace->update([
            ...$data,
            'country_code' => $country->iso2,
            'currency_code' => $country->currency_code,
            'billing_country_code' => $billingCountry->iso2,
            'billing_currency_code' => $billingCountry->currency_code,
            'company_profile_completed_at' => now(),
        ]);
        $audit->record(AuditLog::UPDATED_COMPANY, $workspace, $request->user(), $workspace, request: $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Company settings saved.']);

        return to_route('app.settings.company.edit');
    }
}
