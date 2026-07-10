<?php

namespace App\Http\Requests\Mvp;

use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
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
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'improved_body' => ['required', 'string', 'max:12000'],
            'hashtags' => ['nullable', 'string', 'max:500'],
            'call_to_action' => ['nullable', 'string', 'max:255'],
        ];
    }
}
