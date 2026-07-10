<?php

namespace App\Policies;

use App\Models\GeneratedVideo;
use App\Models\User;

class GeneratedVideoPolicy
{
    public function view(User $user, GeneratedVideo $generatedVideo): bool
    {
        if ($user->isSuperAdmin()) {
            return false;
        }

        $workspaceId = $generatedVideo->post?->project()->value('workspace_id');

        return is_numeric($workspaceId)
            && $user->workspaces()->whereKey((int) $workspaceId)->exists();
    }

    public function update(User $user, GeneratedVideo $generatedVideo): bool
    {
        return $this->view($user, $generatedVideo);
    }

    public function download(User $user, GeneratedVideo $generatedVideo): bool
    {
        return $this->view($user, $generatedVideo);
    }

    public function delete(User $user, GeneratedVideo $generatedVideo): bool
    {
        return false;
    }
}
