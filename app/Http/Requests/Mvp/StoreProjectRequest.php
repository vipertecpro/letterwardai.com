<?php

namespace App\Http\Requests\Mvp;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $workspace = $this->attributes->get('currentWorkspace');

        return $user instanceof User
            && $workspace instanceof Workspace
            && $user->can('create', [Project::class, $workspace]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'target_platform' => ['nullable', 'string', 'max:80'],
            'channels' => ['nullable', 'array', 'max:6'],
            'channels.*' => ['string', 'max:80', 'distinct'],
            'tone' => ['nullable', 'string', 'max:80'],
        ];
    }
}
