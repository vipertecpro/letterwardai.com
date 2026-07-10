<?php

namespace App\Http\Requests\Mvp;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateProjectVideoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $workspace = $this->attributes->get('currentWorkspace');
        $project = $this->route('project');

        if (! $user instanceof User || ! $workspace instanceof Workspace || ! $project instanceof Project) {
            return false;
        }

        return (int) $project->workspace_id === $workspace->id
            && $user->can('update', $project);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'aspect_ratio' => ['nullable', Rule::in(['9:16', '1:1', '16:9'])],
            'duration_seconds' => ['nullable', 'integer', Rule::in([4, 8, 12])],
        ];
    }
}
