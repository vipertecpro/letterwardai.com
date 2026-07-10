<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Billing\StoreManualInvoiceRequest;
use App\Models\AuditLog;
use App\Models\CompanySubscription;
use App\Models\Invoice;
use App\Models\Workspace;
use App\Services\AuditLogService;
use App\Services\Billing\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/invoices/index', [
            'invoices' => Invoice::with('workspace:id,name,company_email')->latest()->paginate(20),
            'companies' => Workspace::orderBy('name')->get(['id', 'name']),
            'subscriptions' => CompanySubscription::with('workspace:id,name')->latest()->limit(100)->get(['id', 'workspace_id', 'plan_name_snapshot', 'status']),
        ]);
    }

    public function store(
        StoreManualInvoiceRequest $request,
        InvoiceService $invoices,
        AuditLogService $audit,
    ): RedirectResponse {
        $validated = $request->validated();
        $workspace = Workspace::findOrFail((int) $validated['workspace_id']);
        $subscription = isset($validated['company_subscription_id'])
            ? CompanySubscription::find((int) $validated['company_subscription_id'])
            : null;
        $invoice = $invoices->createManualInvoice($workspace, $subscription, $validated);

        $audit->record(AuditLog::INVOICE_CREATED, $workspace, $request->user(), $invoice, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Manual invoice created.']);
    }
}
