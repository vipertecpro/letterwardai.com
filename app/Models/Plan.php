<?php

namespace App\Models;

use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    public const FREE_TRIAL = 'free-trial';

    public const STARTER = 'starter';

    public const BUSINESS = 'business';

    public const CUSTOMER_PLAN_SLUGS = [
        self::FREE_TRIAL,
        self::STARTER,
        self::BUSINESS,
    ];

    public const BILLING_TYPE_SUBSCRIPTION = 'subscription';

    public const BILLING_TYPE_CUSTOM = 'custom';

    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'short_description',
        'description',
        'badge_label',
        'display_order',
        'trial_days',
        'price_monthly',
        'price_yearly',
        'currency',
        'max_users',
        'max_projects',
        'monthly_ai_credits',
        'max_storage_mb',
        'max_generated_assets',
        'max_video_minutes',
        'ai_enabled',
        'post_generation_enabled',
        'image_generation_enabled',
        'video_generation_enabled',
        'asset_downloads_enabled',
        'priority_queue_enabled',
        'priority_support_enabled',
        'multi_platform_publishing_enabled',
        'team_collaboration_enabled',
        'stripe_product_id',
        'stripe_monthly_price_id',
        'stripe_yearly_price_id',
        'is_active',
        'is_public',
        'is_featured',
        'is_custom',
        'billing_type',
        'metadata',
    ];

    protected $attributes = [
        'display_order' => 0,
        'is_active' => true,
        'is_public' => true,
        'is_featured' => false,
        'is_custom' => false,
        'billing_type' => self::BILLING_TYPE_SUBSCRIPTION,
        'ai_enabled' => true,
        'post_generation_enabled' => true,
        'image_generation_enabled' => true,
        'video_generation_enabled' => true,
        'asset_downloads_enabled' => true,
        'priority_queue_enabled' => false,
        'priority_support_enabled' => false,
        'multi_platform_publishing_enabled' => false,
        'team_collaboration_enabled' => false,
    ];

    /**
     * @return HasMany<CompanySubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(CompanySubscription::class);
    }

    /**
     * @return HasMany<PlanPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    /**
     * @return HasMany<PlanFeature, $this>
     */
    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class)->orderBy('display_order')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_monthly' => 'integer',
            'price_yearly' => 'integer',
            'display_order' => 'integer',
            'trial_days' => 'integer',
            'max_users' => 'integer',
            'max_projects' => 'integer',
            'monthly_ai_credits' => 'integer',
            'max_storage_mb' => 'integer',
            'max_generated_assets' => 'integer',
            'max_video_minutes' => 'integer',
            'ai_enabled' => 'boolean',
            'post_generation_enabled' => 'boolean',
            'image_generation_enabled' => 'boolean',
            'video_generation_enabled' => 'boolean',
            'asset_downloads_enabled' => 'boolean',
            'priority_queue_enabled' => 'boolean',
            'priority_support_enabled' => 'boolean',
            'multi_platform_publishing_enabled' => 'boolean',
            'team_collaboration_enabled' => 'boolean',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'is_featured' => 'boolean',
            'is_custom' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
