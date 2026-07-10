<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isSuperAdmin() && $user->workspaces()->exists();
    }

    public function view(User $user, Project $project): bool
    {
        if ($user->isSuperAdmin()) {
            return false;
        }

        return $user->workspaces()
            ->whereKey($project->workspace_id)
            ->exists();
    }

    public function create(User $user, ?Workspace $workspace = null): bool
    {
        if ($user->isSuperAdmin()) {
            return false;
        }

        if (! $workspace instanceof Workspace) {
            return $user->workspaces()->exists();
        }

        return $user->belongsToWorkspace($workspace);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }

    public function restore(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }

    public function forceDelete(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }
}
