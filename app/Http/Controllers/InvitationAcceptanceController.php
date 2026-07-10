<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcceptCompanyInvitationRequest;
use App\Models\AuditLog;
use App\Models\CompanyInvitation;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InvitationAcceptanceController extends Controller
{
    public function show(string $token): Response
    {
        $invitation = CompanyInvitation::query()
            ->with('workspace:id,name')
            ->where('token', $token)
            ->firstOrFail();

        abort_unless($invitation->isPending(), 404);

        return Inertia::render('invitations/show', [
            'invitation' => [
                'token' => $invitation->token,
                'name' => $invitation->name,
                'email' => $invitation->email,
                'role' => $invitation->role,
                'workspace_name' => $invitation->workspace->name,
                'expires_at' => $invitation->expires_at,
            ],
        ]);
    }

    public function store(
        AcceptCompanyInvitationRequest $request,
        string $token,
        AuditLogService $audit,
    ): RedirectResponse {
        $invitation = CompanyInvitation::query()
            ->with('workspace')
            ->where('token', $token)
            ->firstOrFail();

        abort_unless($invitation->isPending(), 404);

        $user = DB::transaction(function () use ($request, $invitation, $audit): User {
            $user = User::create([
                'name' => $request->validated('name'),
                'email' => $invitation->email,
                'password' => $request->validated('password'),
                'role' => $invitation->role,
                'status' => User::STATUS_ACTIVE,
                'invited_by' => $invitation->invited_by,
                'email_verified_at' => now(),
            ]);

            $invitation->workspace->users()->attach($user->id, ['role' => $invitation->role]);
            $invitation->update([
                'status' => CompanyInvitation::STATUS_ACCEPTED,
                'accepted_at' => now(),
            ]);

            $audit->record(AuditLog::ACCEPTED_INVITE, $invitation->workspace, $user, $invitation, request: $request);

            return $user;
        });

        Auth::login($user);

        return redirect()->route('app.projects.index');
    }
}
