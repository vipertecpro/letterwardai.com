<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use App\Services\Workspaces\WorkspaceProvisioner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->attributes->get('currentWorkspace');

        if (! $workspace instanceof Workspace) {
            $workspace = app(WorkspaceProvisioner::class)->ensureFor($request->user());
            $request->attributes->set('currentWorkspace', $workspace);
        }

        abort_unless($workspace->isActive(), 403, 'Your company workspace is inactive. Please contact support.');

        return $next($request);
    }
}
