<?php

namespace App\Services\Billing;

use App\Models\CompanySubscription;
use App\Models\Invoice;
use App\Models\Workspace;

class InvoiceService
{
    public function nextInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $next = Invoice::query()
            ->where('invoice_number', 'like', "LW-INV-{$year}-%")
            ->count() + 1;

        return 'LW-INV-'.$year.'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createManualInvoice(Workspace $workspace, ?CompanySubscription $subscription, array $data): Invoice
    {
        return Invoice::create([
            'workspace_id' => $workspace->id,
            'company_subscription_id' => $subscription?->id,
            'invoice_number' => $data['invoice_number'] ?? $this->nextInvoiceNumber(),
            'provider' => CompanySubscription::PROVIDER_MANUAL,
            'status' => $data['status'] ?? Invoice::STATUS_OPEN,
            'currency' => $data['currency'] ?? 'INR',
            'subtotal_amount' => (int) $data['subtotal_amount'],
            'tax_amount' => isset($data['tax_amount']) ? (int) $data['tax_amount'] : null,
            'discount_amount' => isset($data['discount_amount']) ? (int) $data['discount_amount'] : null,
            'total_amount' => (int) $data['total_amount'],
            'issue_date' => $data['issue_date'] ?? now()->toDateString(),
            'due_date' => $data['due_date'] ?? now()->addDays(7)->toDateString(),
            'billing_name' => $data['billing_name'] ?? $workspace->billing_name ?? $workspace->name,
            'billing_email' => $data['billing_email'] ?? $workspace->billing_email ?? $workspace->company_email,
            'line_items' => $data['line_items'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
