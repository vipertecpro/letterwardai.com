<?php

namespace App\Policies\Concerns;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;

trait AuthorizesWorkspaceAccess
{
    public function view(User $user, Model $model): bool
    {
        return $this->belongsToSameWorkspace($user, $model);
    }

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->workspaces()->exists();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->workspaces()->exists();
    }

    public function update(User $user, Model $model): bool
    {
        return $this->adminForModelWorkspace($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->adminForModelWorkspace($user, $model);
    }

    protected function belongsToSameWorkspace(User $user, Model $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $workspace = $this->workspaceFromModel($model);

        return $workspace instanceof Workspace && $user->belongsToWorkspace($workspace);
    }

    protected function adminForModelWorkspace(User $user, Model $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $workspace = $this->workspaceFromModel($model);

        return $workspace instanceof Workspace && $user->isCompanyAdminFor($workspace);
    }

    protected function workspaceFromModel(Model $model): ?Workspace
    {
        $workspace = $model->getRelationValue('workspace');

        if ($workspace instanceof Workspace) {
            return $workspace;
        }

        $workspaceId = $model->getAttribute('workspace_id');

        return is_numeric($workspaceId) ? Workspace::find((int) $workspaceId) : null;
    }
}
