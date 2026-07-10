<?php

namespace App\Services\Billing;

use App\Models\AuditLog;
use App\Models\CompanySubscription;
use App\Models\Invoice;
use App\Models\PaymentRecord;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\StripeWebhookEvent;
use App\Models\Workspace;
use App\Services\AuditLogService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Stripe\Webhook;
use Throwable;

class StripeWebhookService
{
    public function __construct(
        private StripeSubscriptionSyncService $subscriptions,
        private BillingService $billing,
        private AuditLogService $audit,
    ) {}

    public function verifyAndStore(string $payload, ?string $signature): StripeWebhookEvent
    {
        $secret = config('services.stripe.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException('Stripe webhook secret is not configured.');
        }

        $event = Webhook::constructEvent($payload, $signature ?? '', $secret);
        $data = $event->toArray();

        return StripeWebhookEvent::firstOrCreate(
            ['stripe_event_id' => $data['id']],
            [
                'event_type' => $data['type'],
                'payload' => $data,
                'status' => StripeWebhookEvent::STATUS_PENDING,
            ],
        );
    }

    public function process(StripeWebhookEvent $event): void
    {
        if ($event->status === StripeWebhookEvent::STATUS_PROCESSED) {
            return;
        }

        try {
            DB::transaction(function () use ($event): void {
                $type = $event->event_type;
                $object = data_get($event->payload, 'data.object', []);

                match ($type) {
                    'checkout.session.completed' => $this->handleCheckoutCompleted($object),
                    'customer.subscription.created',
                    'customer.subscription.updated' => $this->subscriptions->syncFromStripeArray($object),
                    'customer.subscription.deleted' => $this->handleSubscriptionDeleted($object),
                    'invoice.created',
                    'invoice.finalized' => $this->syncInvoice($object),
                    'invoice.paid',
                    'invoice.payment_succeeded' => $this->handleInvoicePaid($object),
                    'invoice.payment_failed' => $this->handleInvoicePaymentFailed($object),
                    'customer.subscription.trial_will_end' => $this->audit->record('billing.trial_will_end'),
                    default => null,
                };

                $event->forceFill([
                    'status' => StripeWebhookEvent::STATUS_PROCESSED,
                    'processed_at' => now(),
                    'error_message' => null,
                ])->save();
            });
        } catch (Throwable $exception) {
            $event->forceFill([
                'status' => StripeWebhookEvent::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
            ])->save();

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function handleCheckoutCompleted(array $session): void
    {
        $workspace = $this->workspaceFromPayload($session);
        $plan = $this->planFromPayload($session);
        $planPrice = $this->planPriceFromPayload($session);

        if (! $workspace instanceof Workspace) {
            throw new RuntimeException('Stripe checkout session is missing valid workspace metadata.');
        }

        if (! $plan instanceof Plan) {
            throw new RuntimeException('Stripe checkout session is missing valid plan metadata.');
        }

        $workspace->forceFill(['stripe_customer_id' => data_get($session, 'customer')])->save();

        CompanySubscription::updateOrCreate(
            ['stripe_checkout_session_id' => data_get($session, 'id')],
            [
                'workspace_id' => $workspace->id,
                'plan_id' => $plan->id,
                'plan_price_id' => $planPrice?->id,
                'plan_name_snapshot' => $plan->name,
                'price_snapshot' => is_numeric(data_get($session, 'metadata.price_snapshot')) ? (int) data_get($session, 'metadata.price_snapshot') : $planPrice?->monthly_amount,
                'status' => CompanySubscription::STATUS_INCOMPLETE,
                'billing_cycle' => data_get($session, 'metadata.billing_cycle', 'monthly'),
                'country_code' => data_get($session, 'metadata.country_code'),
                'currency_code' => data_get($session, 'metadata.currency_code') ?: $planPrice?->currency_code,
                'currency_symbol' => data_get($session, 'metadata.currency_symbol') ?: $planPrice?->currency_symbol,
                'billing_country_code' => data_get($session, 'metadata.country_code'),
                'provider' => CompanySubscription::PROVIDER_STRIPE,
                'stripe_customer_id' => data_get($session, 'customer'),
                'stripe_subscription_id' => data_get($session, 'subscription'),
                'metadata' => data_get($session, 'metadata'),
            ],
        );

        $this->audit->record('billing.stripe_checkout_completed', $workspace, entity: $workspace);
    }

    /**
     * @param  array<string, mixed>  $subscription
     */
    private function handleSubscriptionDeleted(array $subscription): void
    {
        $local = $this->subscriptions->syncFromStripeArray($subscription);

        if ($local instanceof CompanySubscription) {
            $local->update([
                'status' => CompanySubscription::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);
            $this->audit->record('billing.stripe_subscription_cancelled', $local->workspace, entity: $local);
        }
    }

    /**
     * @param  array<string, mixed>  $stripeInvoice
     */
    private function handleInvoicePaid(array $stripeInvoice): void
    {
        $invoice = $this->syncInvoice($stripeInvoice, Invoice::STATUS_PAID);
        $subscription = $invoice->subscription;

        PaymentRecord::updateOrCreate(
            ['provider_payment_id' => data_get($stripeInvoice, 'payment_intent') ?: data_get($stripeInvoice, 'id').':paid'],
            [
                'workspace_id' => $invoice->workspace_id,
                'company_subscription_id' => $invoice->company_subscription_id,
                'invoice_id' => $invoice->id,
                'provider' => CompanySubscription::PROVIDER_STRIPE,
                'amount' => (int) (data_get($stripeInvoice, 'amount_paid') ?? $invoice->total_amount),
                'currency' => strtoupper((string) data_get($stripeInvoice, 'currency', $invoice->currency)),
                'payment_method' => 'stripe',
                'payment_date' => now(),
                'status' => PaymentRecord::STATUS_CONFIRMED,
                'metadata' => $stripeInvoice,
            ],
        );

        if ($subscription instanceof CompanySubscription) {
            $subscription->update(['status' => CompanySubscription::STATUS_ACTIVE]);

            if ($subscription->plan instanceof Plan) {
                $this->billing->applyPlanToWorkspace($subscription->workspace, $subscription->plan);
            }
        }

        $this->audit->record(AuditLog::STRIPE_INVOICE_PAID, $invoice->workspace, entity: $invoice);
    }

    /**
     * @param  array<string, mixed>  $stripeInvoice
     */
    private function handleInvoicePaymentFailed(array $stripeInvoice): void
    {
        $invoice = $this->syncInvoice($stripeInvoice, Invoice::STATUS_FAILED);

        if ($invoice->subscription instanceof CompanySubscription) {
            $invoice->subscription->update(['status' => CompanySubscription::STATUS_PAST_DUE]);
        }

        $this->audit->record(AuditLog::STRIPE_PAYMENT_FAILED, $invoice->workspace, entity: $invoice);
    }

    /**
     * @param  array<string, mixed>  $stripeInvoice
     */
    private function syncInvoice(array $stripeInvoice, ?string $status = null): Invoice
    {
        $workspace = $this->workspaceFromPayload($stripeInvoice);
        $subscription = $this->subscriptionFromPayload($stripeInvoice);

        if (! $workspace instanceof Workspace && $subscription instanceof CompanySubscription) {
            $workspace = $subscription->workspace;
        }

        if (! $workspace instanceof Workspace) {
            throw new RuntimeException('Unable to resolve workspace for Stripe invoice.');
        }

        return Invoice::updateOrCreate(
            ['provider_invoice_id' => data_get($stripeInvoice, 'id')],
            [
                'workspace_id' => $workspace->id,
                'company_subscription_id' => $subscription?->id,
                'invoice_number' => data_get($stripeInvoice, 'number') ?: 'STRIPE-'.data_get($stripeInvoice, 'id'),
                'provider' => CompanySubscription::PROVIDER_STRIPE,
                'status' => $status ?? $this->mapInvoiceStatus((string) data_get($stripeInvoice, 'status', Invoice::STATUS_OPEN)),
                'currency' => strtoupper((string) data_get($stripeInvoice, 'currency', 'inr')),
                'subtotal_amount' => (int) data_get($stripeInvoice, 'subtotal', 0),
                'total_amount' => (int) data_get($stripeInvoice, 'total', 0),
                'hosted_invoice_url' => data_get($stripeInvoice, 'hosted_invoice_url'),
                'invoice_pdf' => data_get($stripeInvoice, 'invoice_pdf'),
                'due_date' => $this->date(data_get($stripeInvoice, 'due_date')),
                'paid_at' => $status === Invoice::STATUS_PAID ? now() : null,
                'billing_name' => data_get($stripeInvoice, 'customer_name'),
                'billing_email' => data_get($stripeInvoice, 'customer_email'),
                'line_items' => data_get($stripeInvoice, 'lines.data'),
                'metadata' => $stripeInvoice,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function workspaceFromPayload(array $payload): ?Workspace
    {
        $workspaceId = data_get($payload, 'metadata.workspace_id');

        if (is_numeric($workspaceId)) {
            return Workspace::find((int) $workspaceId);
        }

        $customerId = data_get($payload, 'customer');

        return is_string($customerId) ? Workspace::where('stripe_customer_id', $customerId)->first() : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function planFromPayload(array $payload): ?Plan
    {
        $planId = data_get($payload, 'metadata.plan_id');

        return is_numeric($planId) ? Plan::find((int) $planId) : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function planPriceFromPayload(array $payload): ?PlanPrice
    {
        $planPriceId = data_get($payload, 'metadata.plan_price_id');

        return is_numeric($planPriceId) ? PlanPrice::find((int) $planPriceId) : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function subscriptionFromPayload(array $payload): ?CompanySubscription
    {
        $stripeSubscriptionId = data_get($payload, 'subscription');

        return is_string($stripeSubscriptionId)
            ? CompanySubscription::where('stripe_subscription_id', $stripeSubscriptionId)->first()
            : null;
    }

    private function mapInvoiceStatus(string $status): string
    {
        return match ($status) {
            'draft' => Invoice::STATUS_DRAFT,
            'paid' => Invoice::STATUS_PAID,
            'void' => Invoice::STATUS_VOID,
            'uncollectible' => Invoice::STATUS_FAILED,
            default => Invoice::STATUS_OPEN,
        };
    }

    private function date(mixed $timestamp): ?string
    {
        return is_numeric($timestamp) ? Carbon::createFromTimestamp((int) $timestamp)->toDateString() : null;
    }
}
