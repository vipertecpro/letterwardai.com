<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeamInvitationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $workspace = app(WorkspaceProvisioner::class)->ensureFor($user);

        return $user->isCompanyAdminFor($workspace);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_COMPANY_ADMIN, User::ROLE_TEAM_MEMBER])],
        ];
    }
}
