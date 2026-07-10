<?php

namespace App\Http\Requests\SuperAdmin\Billing;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBillingSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'default_country' => ['required', 'string', 'size:2'],
            'default_currency' => ['required', 'string', 'size:3'],
            'fallback_country' => ['required', 'string', 'size:2'],
            'fallback_currency' => ['required', 'string', 'size:3'],
            'enable_yearly_pricing' => ['boolean'],
            'enable_free_trial' => ['boolean'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:90'],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:90'],
            'allow_country_switcher' => ['boolean'],
            'require_country_change_approval' => ['boolean'],
            'enable_stripe_checkout' => ['boolean'],
            'enable_manual_billing' => ['boolean'],
            'enable_public_pricing_page' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'default_country' => strtoupper((string) $this->input('default_country')),
            'default_currency' => strtoupper((string) $this->input('default_currency')),
            'fallback_country' => strtoupper((string) $this->input('fallback_country')),
            'fallback_currency' => strtoupper((string) $this->input('fallback_currency')),
        ]);
    }
}
