<?php

namespace App\Models;

use Database\Factories\PlanFeatureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanFeature extends Model
{
    /** @use HasFactory<PlanFeatureFactory> */
    use HasFactory;

    protected $fillable = [
        'plan_id',
        'label',
        'description',
        'is_highlighted',
        'is_available',
        'display_order',
    ];

    protected $attributes = [
        'is_highlighted' => false,
        'is_available' => true,
        'display_order' => 0,
    ];

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_highlighted' => 'boolean',
            'is_available' => 'boolean',
            'display_order' => 'integer',
        ];
    }
}
