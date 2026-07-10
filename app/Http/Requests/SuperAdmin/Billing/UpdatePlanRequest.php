<?php

namespace App\Http\Requests\SuperAdmin\Billing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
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
        $plan = $this->route('plan');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('plans', 'slug')->ignore($plan)],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'badge_label' => ['nullable', 'string', 'max:80'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'price_monthly' => ['nullable', 'integer', 'min:0'],
            'price_yearly' => ['nullable', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'max_users' => ['nullable', 'integer', 'min:0'],
            'max_projects' => ['required', 'integer', 'min:0'],
            'monthly_ai_credits' => ['required', 'integer', 'min:0'],
            'max_storage_mb' => ['nullable', 'integer', 'min:0'],
            'max_generated_assets' => ['nullable', 'integer', 'min:0'],
            'max_video_minutes' => ['nullable', 'integer', 'min:0'],
            'ai_enabled' => ['boolean'],
            'post_generation_enabled' => ['boolean'],
            'image_generation_enabled' => ['boolean'],
            'video_generation_enabled' => ['boolean'],
            'asset_downloads_enabled' => ['boolean'],
            'priority_queue_enabled' => ['boolean'],
            'priority_support_enabled' => ['boolean'],
            'multi_platform_publishing_enabled' => ['boolean'],
            'team_collaboration_enabled' => ['boolean'],
            'is_active' => ['boolean'],
            'is_public' => ['boolean'],
            'is_featured' => ['boolean'],
            'is_custom' => ['boolean'],
            'billing_type' => ['required', 'string', Rule::in(['subscription', 'custom'])],
            'stripe_product_id' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug((string) $this->input('slug')),
            'currency' => strtoupper((string) $this->input('currency', 'INR')),
        ]);
    }
}
