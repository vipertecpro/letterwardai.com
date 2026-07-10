<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\CompanySubscription;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SuccessController extends Controller
{
    public function __invoke(Request $request, WorkspaceProvisioner $workspaces): RedirectResponse
    {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);

        $sessionId = $request->string('session_id')->toString();
        $subscription = $sessionId !== ''
            ? CompanySubscription::where('workspace_id', $workspace->id)
                ->where('stripe_checkout_session_id', $sessionId)
                ->latest('id')
                ->first()
            : $workspace->currentSubscription();

        return to_route('app.settings.billing.edit')->with('toast', [
            'type' => $subscription instanceof CompanySubscription ? 'success' : 'info',
            'message' => $subscription instanceof CompanySubscription
                ? 'Billing status updated.'
                : 'Checkout completed. Subscription activation is confirmed after Stripe webhook processing.',
        ]);
    }
}
