<?php

namespace App\Services\Billing;

use App\Models\PlatformSetting;

class BillingSettingsService
{
    public const GROUP = 'billing';

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'default_country' => config('letterward.default_country', 'IN'),
            'default_currency' => config('letterward.default_currency', 'INR'),
            'fallback_country' => config('letterward.fallback_country', 'US'),
            'fallback_currency' => config('letterward.fallback_currency', 'USD'),
            'enable_yearly_pricing' => true,
            'enable_free_trial' => true,
            'trial_days' => 14,
            'grace_period_days' => 7,
            'allow_country_switcher' => true,
            'require_country_change_approval' => true,
            'enable_stripe_checkout' => true,
            'enable_manual_billing' => true,
            'enable_public_pricing_page' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $setting = PlatformSetting::query()
            ->where('group', self::GROUP)
            ->where('key', 'settings')
            ->first();

        $stored = $setting?->getAttribute('value');

        return array_replace($this->defaults(), is_array($stored) ? $stored : []);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function update(array $settings): array
    {
        $merged = array_replace($this->all(), $settings);

        PlatformSetting::updateOrCreate(
            ['group' => self::GROUP, 'key' => 'settings'],
            ['value' => $merged],
        );

        return $merged;
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }
}
