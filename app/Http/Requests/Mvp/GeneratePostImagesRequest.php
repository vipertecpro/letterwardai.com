<?php

namespace App\Http\Requests\Mvp;

use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;

class GeneratePostImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $workspace = $this->attributes->get('currentWorkspace');
        $post = $this->route('post');

        if (! $user instanceof User || ! $workspace instanceof Workspace || ! $post instanceof Post) {
            return false;
        }

        $projectWorkspaceId = $post->project()->value('workspace_id');

        return (int) $projectWorkspaceId === $workspace->id
            && $user->can('update', $post);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }
}
