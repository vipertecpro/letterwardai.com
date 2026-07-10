<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\PaymentRecord;
use App\Models\User;

class PaymentRecordService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function recordManualPayment(Invoice $invoice, User $user, array $data): PaymentRecord
    {
        $payment = PaymentRecord::create([
            'workspace_id' => $invoice->workspace_id,
            'company_subscription_id' => $invoice->company_subscription_id,
            'invoice_id' => $invoice->id,
            'provider' => 'manual',
            'amount' => (int) $data['amount'],
            'currency' => $data['currency'] ?? $invoice->currency,
            'payment_method' => $data['payment_method'] ?? 'bank_transfer',
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'payment_date' => $data['payment_date'] ?? now(),
            'status' => PaymentRecord::STATUS_CONFIRMED,
            'recorded_by' => $user->id,
            'notes' => $data['notes'] ?? null,
        ]);

        $invoice->update([
            'status' => Invoice::STATUS_PAID,
            'paid_at' => $payment->payment_date,
        ]);

        return $payment;
    }
}
