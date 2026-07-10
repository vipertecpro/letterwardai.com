<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function view(User $user, User $target): bool
    {
        return $this->sharesWorkspaceAsAdmin($user, $target);
    }

    public function update(User $user, User $target): bool
    {
        return $this->sharesWorkspaceAsAdmin($user, $target);
    }

    public function deactivate(User $user, User $target): bool
    {
        return $this->sharesWorkspaceAsAdmin($user, $target) && ! $target->isSuperAdmin();
    }

    private function sharesWorkspaceAsAdmin(User $user, User $target): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $target->workspaces()
            ->get()
            ->contains(fn ($workspace): bool => $user->isCompanyAdminFor($workspace));
    }
}
