<?php

namespace App\Http\Requests\SuperAdmin\Billing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'workspace_id' => ['required', 'integer', 'exists:workspaces,id'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'plan_price_id' => ['nullable', 'integer', 'exists:plan_prices,id'],
            'billing_country_code' => ['nullable', 'string', 'size:2'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'status' => ['required', 'string', Rule::in(['trialing', 'active', 'past_due', 'unpaid', 'expired', 'cancelled', 'suspended'])],
            'billing_cycle' => ['required', 'string', Rule::in(['monthly', 'yearly', 'custom'])],
            'starts_at' => ['nullable', 'date'],
            'current_period_starts_at' => ['nullable', 'date'],
            'trial_ends_at' => ['nullable', 'date'],
            'current_period_ends_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'billing_country_code' => $this->filled('billing_country_code') ? strtoupper((string) $this->input('billing_country_code')) : null,
            'currency_code' => $this->filled('currency_code') ? strtoupper((string) $this->input('currency_code')) : null,
        ]);
    }
}
