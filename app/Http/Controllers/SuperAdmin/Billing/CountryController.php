<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Billing\StoreCountryRequest;
use App\Http\Requests\SuperAdmin\Billing\UpdateCountryRequest;
use App\Models\Country;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CountryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/countries/index', [
            'countries' => Country::query()
                ->withCount(['planPrices'])
                ->orderBy('display_order')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function store(StoreCountryRequest $request, AuditLogService $audit): RedirectResponse
    {
        $country = Country::create($request->validated());

        if ($country->is_default) {
            Country::whereKeyNot($country->id)->update(['is_default' => false]);
        }

        $audit->record('billing.country_created', user: $request->user(), entity: $country, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Country created.']);
    }

    public function update(UpdateCountryRequest $request, Country $country, AuditLogService $audit): RedirectResponse
    {
        $country->update($request->validated());

        if ($country->is_default) {
            Country::whereKeyNot($country->id)->update(['is_default' => false]);
        }

        $audit->record('billing.country_updated', user: $request->user(), entity: $country, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Country updated.']);
    }
}
