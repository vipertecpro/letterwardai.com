<?php

namespace App\Http\Requests\SuperAdmin\Billing;

use App\Models\Plan;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanPriceRequest extends FormRequest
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
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')],
            'country_id' => ['nullable', 'integer', Rule::exists('countries', 'id')],
            'region_code' => ['nullable', 'string', 'max:20'],
            'currency_code' => ['required', 'string', 'size:3'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'monthly_amount' => ['nullable', 'integer', 'min:0'],
            'yearly_amount' => ['nullable', 'integer', 'min:0'],
            'monthly_compare_at_amount' => ['nullable', 'integer', 'min:0'],
            'yearly_compare_at_amount' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'is_public' => ['boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $plan = Plan::find($this->integer('plan_id'));

                if (! $plan instanceof Plan || $plan->is_custom) {
                    return;
                }

                if ($this->input('monthly_amount') === null) {
                    $validator->errors()->add('monthly_amount', 'Monthly amount is required for subscription plans.');
                }

                if ($this->boolean('is_public') && ! $plan->is_active) {
                    $validator->errors()->add('is_public', 'A price cannot be public when its plan is inactive.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'currency_code' => strtoupper((string) $this->input('currency_code')),
            'region_code' => $this->filled('region_code') ? strtoupper((string) $this->input('region_code')) : null,
        ]);
    }
}
