<?php

namespace App\Http\Controllers;

use App\Services\UsageTrackingService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyUsageController extends Controller
{
    public function __invoke(Request $request, WorkspaceProvisioner $workspaces, UsageTrackingService $usage): Response
    {
        $workspace = $workspaces->ensureFor($request->user());
        $canViewUsage = $request->user()->isCompanyAdminFor($workspace);

        return Inertia::render('usage/index', [
            'canViewUsage' => $canViewUsage,
            'usage' => $canViewUsage ? $usage->companySummary($workspace) : null,
            'recentRecords' => $canViewUsage ? $workspace->usageRecords()
                ->with('user:id,name,email')
                ->latest()
                ->limit(15)
                ->get(['id', 'user_id', 'type', 'quantity', 'metadata', 'created_at']) : [],
        ]);
    }
}
