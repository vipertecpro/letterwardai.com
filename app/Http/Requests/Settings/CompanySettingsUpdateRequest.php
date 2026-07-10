<?php

namespace App\Http\Requests\Settings;

use App\Services\Workspaces\WorkspaceProvisioner;
use Illuminate\Foundation\Http\FormRequest;

class CompanySettingsUpdateRequest extends FormRequest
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

        return $user->isCompanyAdminFor(app(WorkspaceProvisioner::class)->ensureFor($user));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:40'],
            'company_website' => ['nullable', 'url', 'max:255'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'billing_country_code' => ['nullable', 'string', 'size:2'],
            'billing_currency_code' => ['nullable', 'string', 'size:3'],
        ];
    }
}
