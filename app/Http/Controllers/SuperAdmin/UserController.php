<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CompanyUsageRecord;
use App\Models\PaymentRecord;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $filters = $request->only(['search', 'role', 'status', 'company', 'created_from', 'created_to']);

        $users = User::query()
            ->with('workspaces:id,name,status,plan_name')
            ->withCount(['projects'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['company'] ?? null, function ($query, string $company): void {
                $query->whereHas('workspaces', fn ($workspaceQuery) => $workspaceQuery->where('name', 'like', '%'.$company.'%'));
            })
            ->when($filters['created_from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['created_to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
                'last_login_at' => $user->last_login_at,
                'created_at' => $user->created_at,
                'companies' => $this->workspaceSummaries($user),
                'projects_count' => $user->projects_count,
            ]);

        return Inertia::render('super-admin/users/index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => [
                User::ROLE_SUPER_ADMIN => 'Super Admin',
                User::ROLE_COMPANY_ADMIN => 'Company Admin',
                User::ROLE_TEAM_MEMBER => 'Team Member',
            ],
            'statuses' => [
                User::STATUS_ACTIVE => 'Active',
                User::STATUS_INACTIVE => 'Inactive',
            ],
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $user->load('workspaces:id,name,status,plan_name');
        $workspaceIds = $user->workspaces->pluck('id')->all();

        return Inertia::render('super-admin/users/show', [
            'platformUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
                'last_login_at' => $user->last_login_at,
                'created_at' => $user->created_at,
                'companies' => $this->workspaceSummaries($user),
            ],
            'stats' => [
                'projects' => Project::whereBelongsTo($user)->count(),
                'usage_events' => CompanyUsageRecord::whereBelongsTo($user)->count(),
                'workspace_payments' => PaymentRecord::whereIn('workspace_id', $workspaceIds)->count(),
            ],
            'recentProjects' => Project::query()
                ->whereBelongsTo($user)
                ->latest()
                ->limit(8)
                ->get(['id', 'name', 'status', 'current_step', 'created_at']),
            'recentUsage' => CompanyUsageRecord::query()
                ->whereBelongsTo($user)
                ->latest()
                ->limit(8)
                ->get(['id', 'type', 'quantity', 'created_at']),
            'recentPayments' => PaymentRecord::query()
                ->with('workspace:id,name')
                ->whereIn('workspace_id', $workspaceIds)
                ->latest()
                ->limit(8)
                ->get(['id', 'workspace_id', 'provider', 'amount', 'currency', 'status', 'payment_date']),
        ]);
    }

    /**
     * @return list<array{id: int, name: string, status: string, plan_name: string}>
     */
    private function workspaceSummaries(User $user): array
    {
        $summaries = [];

        foreach ($user->workspaces as $workspace) {
            $summaries[] = [
                'id' => (int) $workspace->id,
                'name' => (string) $workspace->name,
                'status' => (string) $workspace->status,
                'plan_name' => (string) $workspace->plan_name,
            ];
        }

        return $summaries;
    }
}
