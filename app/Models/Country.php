<?php

namespace App\Models;

use Database\Factories\CountryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    /** @use HasFactory<CountryFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'iso2',
        'iso3',
        'currency_code',
        'currency_symbol',
        'locale',
        'is_active',
        'is_default',
        'display_order',
    ];

    protected $attributes = [
        'is_active' => true,
        'is_default' => false,
        'display_order' => 0,
    ];

    /**
     * @return HasMany<PlanPrice, $this>
     */
    public function planPrices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'display_order' => 'integer',
        ];
    }
}
