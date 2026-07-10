<?php

namespace App\Http\Middleware;

use App\Services\Workspaces\WorkspaceProvisioner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentCompany
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(
            'currentWorkspace',
            app(WorkspaceProvisioner::class)->ensureFor($request->user()),
        );

        return $next($request);
    }
}
