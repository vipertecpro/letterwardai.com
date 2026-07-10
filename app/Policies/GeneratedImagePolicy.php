<?php

namespace App\Policies;

use App\Models\GeneratedImage;
use App\Models\User;

class GeneratedImagePolicy
{
    public function view(User $user, GeneratedImage $generatedImage): bool
    {
        if ($user->isSuperAdmin()) {
            return false;
        }

        $workspaceId = $generatedImage->post?->project()->value('workspace_id');

        return is_numeric($workspaceId)
            && $user->workspaces()->whereKey((int) $workspaceId)->exists();
    }

    public function update(User $user, GeneratedImage $generatedImage): bool
    {
        return $this->view($user, $generatedImage);
    }

    public function download(User $user, GeneratedImage $generatedImage): bool
    {
        return $this->view($user, $generatedImage);
    }

    public function delete(User $user, GeneratedImage $generatedImage): bool
    {
        return false;
    }
}
