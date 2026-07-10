<?php

namespace App\Services\Billing;

use App\Models\Country;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;

class CountryPricingService
{
    public function __construct(private BillingSettingsService $settings) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function countryOptions(): array
    {
        return Country::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Country $country): array => [
                'name' => $country->name,
                'iso2' => $country->iso2,
                'currency_code' => $country->currency_code,
                'currency_symbol' => $country->currency_symbol,
                'is_default' => $country->is_default,
                'label' => "{$country->name} — {$country->currency_code}",
            ])
            ->all();
    }

    public function countryForRequest(Request $request): Country
    {
        $selected = $request->string('country')->upper()->toString();
        $detected = $this->detectedCountryCode($request);
        $user = $request->user();
        $workspace = $user instanceof User && ! $user->isSuperAdmin()
            ? $user->workspaces()->oldest('workspaces.id')->first()
            : null;

        return $this->countryForCode(
            $selected
                ?: $workspace?->billing_country_code
                ?: $workspace?->country_code
                ?: $detected
                ?: (string) $this->settings->get('default_country'),
        );
    }

    public function countryForWorkspace(Workspace $workspace): Country
    {
        return $this->countryForCode(
            $workspace->billing_country_code
                ?: $workspace->country_code
                ?: (string) $this->settings->get('default_country'),
        );
    }

    public function countryForCode(?string $code): Country
    {
        $normalized = strtoupper((string) $code);

        $country = Country::query()
            ->where('is_active', true)
            ->where('iso2', $normalized)
            ->first();

        if ($country instanceof Country) {
            return $country;
        }

        $fallback = Country::query()
            ->where('is_active', true)
            ->where('iso2', (string) $this->settings->get('fallback_country'))
            ->first();

        if ($fallback instanceof Country) {
            return $fallback;
        }

        $default = Country::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if ($default instanceof Country) {
            return $default;
        }

        return new Country([
            'name' => 'India',
            'iso2' => 'IN',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'is_active' => true,
            'is_default' => true,
        ]);
    }

    private function detectedCountryCode(Request $request): ?string
    {
        $code = null;

        foreach ([
            $request->headers->get('CF-IPCountry'),
            $request->headers->get('X-Country-Code'),
            $request->server('HTTP_CF_IPCOUNTRY'),
            $request->server('HTTP_X_COUNTRY_CODE'),
        ] as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                $code = strtoupper($candidate);

                break;
            }
        }

        if ($code === null) {
            return null;
        }

        if (preg_match('/^[A-Z]{2}$/', $code) === 1) {
            return $code;
        }

        $language = strtoupper($request->getPreferredLanguage() ?? '');

        return match (true) {
            str_contains($language, 'GB') => 'GB',
            str_contains($language, 'IN') => 'IN',
            str_contains($language, 'DE'),
            str_contains($language, 'FR'),
            str_contains($language, 'ES'),
            str_contains($language, 'IT'),
            str_contains($language, 'NL') => 'EU',
            default => null,
        };
    }

    public function priceForPlan(Plan $plan, Country $country): ?PlanPrice
    {
        $countryPrice = $plan->prices()
            ->where('is_active', true)
            ->where('is_public', true)
            ->where('country_id', $country->id)
            ->first();

        if ($countryPrice instanceof PlanPrice) {
            return $countryPrice;
        }

        return $plan->prices()
            ->where('is_active', true)
            ->where('is_public', true)
            ->where('currency_code', (string) $this->settings->get('fallback_currency'))
            ->orderByRaw('country_id IS NULL DESC')
            ->first();
    }

    public function minorAmount(int $amount, string $currency): int
    {
        return in_array(strtoupper($currency), [
            'BIF',
            'CLP',
            'DJF',
            'GNF',
            'JPY',
            'KMF',
            'KRW',
            'MGA',
            'PYG',
            'RWF',
            'UGX',
            'VND',
            'VUV',
            'XAF',
            'XOF',
            'XPF',
        ], true) ? $amount : $amount * 100;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function formattedPlans(Country $country): array
    {
        return Plan::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->with([
                'features',
                'prices' => fn ($query) => $query->where('is_active', true)->where('is_public', true),
                'prices.country',
            ])
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(function (Plan $plan) use ($country): array {
                $price = $plan->is_custom ? null : $this->priceForPlan($plan, $country);

                return [
                    'id' => $plan->id,
                    'slug' => $plan->slug,
                    'name' => $plan->name,
                    'short_description' => $plan->short_description,
                    'description' => $plan->description,
                    'badge_label' => $plan->badge_label,
                    'is_featured' => $plan->is_featured,
                    'is_custom' => $plan->is_custom,
                    'price' => $price instanceof PlanPrice ? $price->currency_symbol.number_format($price->monthly_amount).'/month' : 'Custom',
                    'plan_price_id' => $price?->id,
                    'monthly_amount' => $price?->monthly_amount,
                    'yearly_amount' => $price?->yearly_amount,
                    'monthly_compare_at_amount' => $price?->monthly_compare_at_amount,
                    'yearly_compare_at_amount' => $price?->yearly_compare_at_amount,
                    'currency_code' => $price?->currency_code,
                    'currency_symbol' => $price?->currency_symbol,
                    'country_code' => $price instanceof PlanPrice ? ($price->countryCode() ?? $country->iso2) : $country->iso2,
                    'stripe_monthly_price_id' => $price?->stripe_monthly_price_id,
                    'stripe_yearly_price_id' => $price?->stripe_yearly_price_id,
                    'features' => $plan->features->map(fn ($feature): array => [
                        'id' => $feature->id,
                        'label' => $feature->label,
                        'description' => $feature->description,
                        'is_highlighted' => $feature->is_highlighted,
                        'is_available' => $feature->is_available,
                    ])->values()->all(),
                ];
            })
            ->all();
    }
}
