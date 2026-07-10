<?php

namespace App\Models;

use Database\Factories\PlanPriceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $plan_id
 * @property int|null $country_id
 * @property string $currency_code
 * @property string $currency_symbol
 * @property int $monthly_amount
 * @property int|null $yearly_amount
 * @property int|null $monthly_compare_at_amount
 * @property int|null $yearly_compare_at_amount
 * @property string|null $stripe_monthly_price_id
 * @property string|null $stripe_yearly_price_id
 * @property bool $stripe_monthly_price_active
 * @property bool $stripe_yearly_price_active
 * @property bool $is_active
 * @property bool $is_public
 * @property array<string, mixed>|null $metadata
 * @property-read Plan $plan
 * @property-read Country|null $country
 */
class PlanPrice extends Model
{
    /** @use HasFactory<PlanPriceFactory> */
    use HasFactory;

    protected $fillable = [
        'plan_id',
        'country_id',
        'region_code',
        'currency_code',
        'currency_symbol',
        'monthly_amount',
        'yearly_amount',
        'monthly_compare_at_amount',
        'yearly_compare_at_amount',
        'stripe_monthly_price_id',
        'stripe_yearly_price_id',
        'stripe_monthly_price_active',
        'stripe_yearly_price_active',
        'is_active',
        'is_public',
        'metadata',
    ];

    protected $attributes = [
        'stripe_monthly_price_active' => false,
        'stripe_yearly_price_active' => false,
        'is_active' => true,
        'is_public' => true,
    ];

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Resolve the nullable country relation without assuming every price is country-scoped.
     */
    public function countryCode(): ?string
    {
        $country = $this->getRelationValue('country');

        return $country instanceof Country ? $country->iso2 : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_amount' => 'integer',
            'yearly_amount' => 'integer',
            'monthly_compare_at_amount' => 'integer',
            'yearly_compare_at_amount' => 'integer',
            'stripe_monthly_price_active' => 'boolean',
            'stripe_yearly_price_active' => 'boolean',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
