<?php

namespace App\Http\Controllers\SuperAdmin\Billing;

use App\Http\Controllers\Controller;
use App\Models\StripeWebhookEvent;
use App\Services\Billing\StripeWebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StripeEventController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/stripe-events/index', [
            'events' => StripeWebhookEvent::latest()->paginate(20),
        ]);
    }

    public function show(Request $request, StripeWebhookEvent $stripeEvent): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/billing/stripe-events/show', [
            'event' => $stripeEvent,
        ]);
    }

    public function retry(Request $request, StripeWebhookEvent $stripeEvent, StripeWebhookService $webhooks): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $stripeEvent->update(['status' => StripeWebhookEvent::STATUS_PENDING, 'error_message' => null]);
        $webhooks->process($stripeEvent);

        return back()->with('toast', ['type' => 'success', 'message' => 'Stripe event retried.']);
    }
}
