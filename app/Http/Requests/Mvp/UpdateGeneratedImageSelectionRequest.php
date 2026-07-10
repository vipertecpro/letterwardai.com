<?php

namespace App\Http\Requests\Mvp;

use App\Models\GeneratedImage;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGeneratedImageSelectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $workspace = $this->attributes->get('currentWorkspace');
        $generatedImage = $this->route('generatedImage');

        if (! $user instanceof User || ! $workspace instanceof Workspace || ! $generatedImage instanceof GeneratedImage) {
            return false;
        }

        $projectWorkspaceId = $generatedImage->post?->project()->value('workspace_id');

        return (int) $projectWorkspaceId === $workspace->id
            && $user->can('update', $generatedImage);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'is_selected' => ['required', 'boolean'],
        ];
    }
}
