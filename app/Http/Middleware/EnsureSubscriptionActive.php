<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use App\Services\Billing\BillingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->attributes->get('currentWorkspace');

        abort_unless($workspace instanceof Workspace, 403);
        abort_unless(app(BillingService::class)->hasActiveSubscription($workspace), 403, 'Your company subscription is not active.');

        return $next($request);
    }
}
