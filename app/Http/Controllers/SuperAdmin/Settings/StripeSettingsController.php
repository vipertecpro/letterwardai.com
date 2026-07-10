<?php

namespace App\Http\Controllers\SuperAdmin\Settings;

use App\Http\Controllers\Controller;
use App\Models\StripeWebhookEvent;
use App\Services\Billing\StripePlanSyncService;
use App\Services\Platform\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StripeSettingsController extends Controller
{
    public function edit(Request $request, PlatformSettingsService $settings): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/settings/stripe', [
            'stripeStatus' => $settings->stripeStatus(),
            'recentFailedEvents' => StripeWebhookEvent::query()
                ->where('status', StripeWebhookEvent::STATUS_FAILED)
                ->latest()
                ->limit(5)
                ->get(['id', 'stripe_event_id', 'event_type', 'status', 'error_message', 'created_at']),
            'latestEvent' => StripeWebhookEvent::query()
                ->latest()
                ->first(['id', 'stripe_event_id', 'event_type', 'status', 'created_at']),
        ]);
    }

    public function sync(Request $request, StripePlanSyncService $sync): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $messages = $sync->sync();

        return back()->with('toast', [
            'type' => 'success',
            'message' => implode(' ', $messages) ?: 'No plans needed syncing.',
        ]);
    }
}
