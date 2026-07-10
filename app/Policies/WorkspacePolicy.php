<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $user->isSuperAdmin() || $user->belongsToWorkspace($workspace);
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $user->isCompanyAdminFor($workspace);
    }

    public function manageTeam(User $user, Workspace $workspace): bool
    {
        return $user->isCompanyAdminFor($workspace);
    }

    public function manageSettings(User $user, Workspace $workspace): bool
    {
        return $user->isCompanyAdminFor($workspace);
    }

    public function manageBilling(User $user, Workspace $workspace): bool
    {
        return $user->isCompanyAdminFor($workspace);
    }
}
