<?php

namespace App\Http\Middleware;

use App\Models\CompanySubscription;
use App\Models\Workspace;
use App\Services\UsageTrackingService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(private UsageTrackingService $usage) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $workspace = $user
            ? $user->workspaces()->oldest('workspaces.id')->first()
            : null;
        $role = $workspace !== null ? $user->workspaceRole($workspace) : null;
        $isCompanyAdmin = $workspace !== null && $user->isCompanyAdminFor($workspace);
        $usageSummary = $workspace instanceof Workspace ? $this->usage->studioSummary($workspace) : null;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'workspace' => $workspace ? [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'status' => $workspace->status,
                'plan_label' => $usageSummary['plan_name'] ?? $this->currentPlanLabel($workspace),
                'usage_summary' => $usageSummary,
                'role' => $role,
                'is_super_admin' => $user->isSuperAdmin(),
                'can_manage_team' => $isCompanyAdmin,
                'can_manage_company_settings' => $isCompanyAdmin,
                'can_view_usage' => $isCompanyAdmin,
                'can_manage_billing' => $isCompanyAdmin,
            ] : null,
            'flash' => [
                'toast' => $request->session()->get('toast'),
                'status' => $request->session()->get('status'),
                'success' => $request->session()->get('success'),
                'message' => $request->session()->get('message'),
                'info' => $request->session()->get('info'),
                'warning' => $request->session()->get('warning'),
                'error' => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    private function currentPlanLabel(Workspace $workspace): string
    {
        $subscription = $workspace->subscriptions()
            ->whereIn('status', [
                CompanySubscription::STATUS_TRIALING,
                CompanySubscription::STATUS_ACTIVE,
            ])
            ->latest('starts_at')
            ->latest('id')
            ->first(['id', 'workspace_id', 'plan_name_snapshot', 'status', 'starts_at']);

        if ($subscription?->status === CompanySubscription::STATUS_TRIALING) {
            return 'Free Trial';
        }

        return $subscription?->plan_name_snapshot ?: $workspace->plan_name;
    }
}
