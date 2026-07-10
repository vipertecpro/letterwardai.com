<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Billing\StoreManualPaymentRequest;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PaymentRecord;
use App\Models\Workspace;
use App\Services\AuditLogService;
use App\Services\Billing\PaymentRecordService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $filters = $request->only([
            'company',
            'provider',
            'status',
            'currency',
            'payment_method',
            'date_from',
            'date_to',
            'invoice',
            'reference',
        ]);
        $summaryQuery = $this->applyFilters(PaymentRecord::query(), $filters);

        return Inertia::render('super-admin/billing/payments/index', [
            'payments' => $this->applyFilters(
                PaymentRecord::query()->with([
                    'workspace:id,name,company_email',
                    'invoice:id,invoice_number',
                    'recorder:id,name',
                ]),
                $filters,
            )
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'filters' => $filters,
            'totals' => [
                'by_status' => (clone $summaryQuery)
                    ->selectRaw('status, currency, COUNT(*) as count, SUM(amount) as total_amount')
                    ->groupBy('status', 'currency')
                    ->orderBy('status')
                    ->orderBy('currency')
                    ->get(),
                'received_by_currency' => (clone $summaryQuery)
                    ->where('status', PaymentRecord::STATUS_CONFIRMED)
                    ->selectRaw('currency, COUNT(*) as count, SUM(amount) as total_amount')
                    ->groupBy('currency')
                    ->orderBy('currency')
                    ->get(),
                'received_this_month_by_currency' => (clone $summaryQuery)
                    ->where('status', PaymentRecord::STATUS_CONFIRMED)
                    ->whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])
                    ->selectRaw('currency, COUNT(*) as count, SUM(amount) as total_amount')
                    ->groupBy('currency')
                    ->orderBy('currency')
                    ->get(),
            ],
            'companies' => Workspace::query()
                ->orderBy('name')
                ->limit(200)
                ->get(['id', 'name']),
            'openInvoices' => Invoice::with('workspace:id,name')
                ->whereIn('status', [Invoice::STATUS_OPEN, Invoice::STATUS_OVERDUE, Invoice::STATUS_ISSUED])
                ->latest()
                ->limit(100)
                ->get(['id', 'workspace_id', 'invoice_number', 'total_amount', 'currency', 'status']),
        ]);
    }

    public function store(
        StoreManualPaymentRequest $request,
        Invoice $invoice,
        PaymentRecordService $payments,
        AuditLogService $audit,
    ): RedirectResponse {
        $payment = $payments->recordManualPayment($invoice, $request->user(), $request->validated());
        $audit->record(AuditLog::MANUAL_PAYMENT_RECORDED, $invoice->workspace, $request->user(), $payment, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Manual payment recorded.']);
    }

    /**
     * @param  Builder<PaymentRecord>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<PaymentRecord>
     */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['company'] ?? null, fn (Builder $query, string $company) => $query->where('workspace_id', $company))
            ->when($filters['provider'] ?? null, fn (Builder $query, string $provider) => $query->where('provider', $provider))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['currency'] ?? null, fn (Builder $query, string $currency) => $query->where('currency', $currency))
            ->when($filters['payment_method'] ?? null, fn (Builder $query, string $method) => $query->where('payment_method', $method))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('payment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('payment_date', '<=', $date))
            ->when($filters['invoice'] ?? null, function (Builder $query, string $invoice): void {
                $query->whereHas('invoice', fn (Builder $invoiceQuery) => $invoiceQuery->where('invoice_number', 'like', '%'.$invoice.'%'));
            })
            ->when($filters['reference'] ?? null, function (Builder $query, string $reference): void {
                $query->where(function (Builder $query) use ($reference): void {
                    $query->where('transaction_reference', 'like', '%'.$reference.'%')
                        ->orWhere('provider_payment_id', 'like', '%'.$reference.'%');
                });
            });
    }
}
