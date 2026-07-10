<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeamInvitationRequest;
use App\Models\AuditLog;
use App\Models\CompanyInvitation;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Billing\BillingService;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeamMemberController extends Controller
{
    public function index(Request $request, WorkspaceProvisioner $workspaces): Response
    {
        $workspace = $workspaces->ensureFor($request->user());
        $canManageTeam = $request->user()->isCompanyAdminFor($workspace);

        return Inertia::render('team/index', [
            'canManageTeam' => $canManageTeam,
            'members' => $canManageTeam ? $workspace->users()
                ->select(['users.id', 'users.name', 'users.email', 'users.role', 'users.status', 'users.invited_by', 'users.last_login_at', 'users.created_at'])
                ->orderBy('users.name')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->getRelationValue('pivot')?->getAttribute('role'),
                    'status' => $user->status,
                    'last_login_at' => $user->last_login_at,
                    'created_at' => $user->created_at,
                ]) : [],
            'invitations' => $canManageTeam ? $workspace->invitations()
                ->with('inviter:id,name')
                ->latest()
                ->get(['id', 'invited_by', 'name', 'email', 'role', 'status', 'expires_at', 'created_at']) : [],
            'limits' => [
                'used' => $workspace->users()->count(),
                'max' => $workspace->max_users,
            ],
            'roles' => [
                User::ROLE_COMPANY_ADMIN => 'Company Admin',
                User::ROLE_TEAM_MEMBER => 'Team Member',
            ],
        ]);
    }

    public function store(
        StoreTeamInvitationRequest $request,
        WorkspaceProvisioner $workspaces,
        BillingService $billing,
        AuditLogService $audit,
    ): RedirectResponse {
        $workspace = $workspaces->ensureFor($request->user());
        $billing->assertPaidUsageAllowed($workspace, 'email');

        if ($workspace->max_users !== null && $workspace->users()->count() >= $workspace->max_users) {
            throw ValidationException::withMessages([
                'email' => 'Your company has reached the team member limit.',
            ]);
        }

        if (User::query()->where('email', $request->validated('email'))->where('status', User::STATUS_ACTIVE)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An active user already exists with this email address.',
            ]);
        }

        $invitation = CompanyInvitation::create([
            'workspace_id' => $workspace->id,
            'invited_by' => $request->user()->id,
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'role' => $request->validated('role'),
            'token' => Str::random(48),
            'expires_at' => now()->addDays(7),
        ]);

        $audit->record(AuditLog::INVITED_USER, $workspace, $request->user(), $invitation, request: $request);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Invitation created. Share this link: '.route('invitations.show', $invitation->token),
        ]);
    }

    public function deactivate(Request $request, User $user, WorkspaceProvisioner $workspaces, AuditLogService $audit): RedirectResponse
    {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);
        abort_unless($user->belongsToWorkspace($workspace), 404);
        abort_if($user->id === $request->user()->id, 422, 'You cannot deactivate your own account.');

        $user->forceFill(['status' => User::STATUS_INACTIVE])->save();
        $audit->record(AuditLog::DEACTIVATED_USER, $workspace, $request->user(), $user, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Team member deactivated.']);
    }

    public function activate(Request $request, User $user, WorkspaceProvisioner $workspaces, AuditLogService $audit): RedirectResponse
    {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);
        abort_unless($user->belongsToWorkspace($workspace), 404);

        $user->forceFill(['status' => User::STATUS_ACTIVE])->save();
        $audit->record(AuditLog::REACTIVATED_USER, $workspace, $request->user(), $user, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Team member reactivated.']);
    }

    public function cancelInvitation(Request $request, CompanyInvitation $invitation, WorkspaceProvisioner $workspaces): RedirectResponse
    {
        $workspace = $workspaces->ensureFor($request->user());
        abort_unless($request->user()->isCompanyAdminFor($workspace), 403);
        abort_unless($invitation->workspace_id === $workspace->id, 404);

        $invitation->update(['status' => CompanyInvitation::STATUS_CANCELLED]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Invitation cancelled.']);
    }
}
