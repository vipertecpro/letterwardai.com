<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\Country;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->removeRetiredDemoSeedData();

        $countries = $this->seedCountries();
        $plans = $this->seedPlans();

        $this->seedPlanPrices($plans, $countries);
        $this->seedPlanFeatures($plans);
        $this->seedChannels();

        if (app()->environment(['local', 'testing'])) {
            $this->seedLocalDemoWorkspace($plans[Plan::FREE_TRIAL]);
        }
    }

    private function seedLocalDemoWorkspace(Plan $plan): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@letterwardai.test'],
            [
                'name' => 'Letterward Admin',
                'password' => Hash::make(Str::random(40)),
                'role' => User::ROLE_SUPER_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
                'last_login_at' => null,
            ],
        );

        $companyAdmin = User::updateOrCreate(
            ['email' => 'priya@acme.test'],
            [
                'name' => 'Priya Sharma',
                'password' => Hash::make(Str::random(40)),
                'role' => User::ROLE_COMPANY_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
                'last_login_at' => null,
            ],
        );

        $this->seedCompanyWorkspace($companyAdmin, $plan);
        $admin->forceFill(['last_login_at' => null])->save();
    }

    private function removeRetiredDemoSeedData(): void
    {
        Workspace::whereIn('slug', ['acme-operations-india', 'nova-support-us'])->delete();

        User::whereIn('email', [
            'arjun@nova.test',
            'rahul@acme.test',
            'sneha@nova.test',
        ])->delete();

        Plan::whereNotIn('slug', Plan::CUSTOMER_PLAN_SLUGS)->delete();
    }

    /**
     * @return array<string, Country>
     */
    private function seedCountries(): array
    {
        $rows = [
            'IN' => ['India', 'IND', 'INR', '₹', 'en_IN', true, 0],
            'US' => ['United States', 'USA', 'USD', '$', 'en_US', false, 10],
            'GB' => ['United Kingdom', 'GBR', 'GBP', '£', 'en_GB', false, 20],
            'EU' => ['Europe', null, 'EUR', '€', 'en_EU', false, 30],
            'OT' => ['Other', null, 'USD', '$', 'en_US', false, 40],
        ];

        $countries = [];

        foreach ($rows as $iso2 => [$name, $iso3, $currency, $symbol, $locale, $default, $displayOrder]) {
            $countries[$iso2] = Country::updateOrCreate(
                ['iso2' => $iso2],
                [
                    'name' => $name,
                    'iso3' => $iso3,
                    'currency_code' => $currency,
                    'currency_symbol' => $symbol,
                    'locale' => $locale,
                    'is_active' => true,
                    'is_default' => $default,
                    'display_order' => $displayOrder,
                ],
            );
        }

        Country::whereNotIn('iso2', array_keys($rows))->update(['is_active' => false]);

        return $countries;
    }

    /**
     * @return array<string, Plan>
     */
    private function seedPlans(): array
    {
        $definitions = [
            Plan::FREE_TRIAL => [
                'name' => 'Free Trial',
                'short_description' => 'Try the AI Content Studio with a small campaign workflow.',
                'description' => 'Evaluate projects, a generated post, generated images, video drafts, and downloadable assets.',
                'badge_label' => 'Trial',
                'display_order' => 0,
                'trial_days' => 7,
                'price_monthly' => 0,
                'price_yearly' => 0,
                'max_users' => 1,
                'max_projects' => 1,
                'monthly_ai_credits' => 10,
                'max_storage_mb' => 250,
                'max_generated_assets' => 10,
                'max_video_minutes' => 1,
                'is_featured' => false,
            ],
            Plan::STARTER => [
                'name' => 'Starter',
                'short_description' => 'For focused campaign production and reusable assets.',
                'description' => 'Create campaign projects, generate posts, review images, draft videos, and download assets.',
                'badge_label' => null,
                'display_order' => 10,
                'price_monthly' => 999,
                'price_yearly' => 9990,
                'max_users' => 2,
                'max_projects' => 25,
                'monthly_ai_credits' => 150,
                'max_storage_mb' => 500,
                'max_generated_assets' => 100,
                'max_video_minutes' => 10,
                'is_featured' => false,
            ],
            Plan::BUSINESS => [
                'name' => 'Business',
                'short_description' => 'For growing teams producing more campaign assets.',
                'description' => 'Higher limits for campaign projects, generated posts, images, video drafts, and downloadable assets.',
                'badge_label' => 'Best fit',
                'display_order' => 20,
                'price_monthly' => 9999,
                'price_yearly' => 99990,
                'max_users' => 15,
                'max_projects' => 500,
                'monthly_ai_credits' => 3000,
                'max_storage_mb' => 5000,
                'max_generated_assets' => 2000,
                'max_video_minutes' => 120,
                'is_featured' => true,
                'priority_queue_enabled' => true,
                'priority_support_enabled' => true,
            ],
        ];

        $plans = [];

        foreach ($definitions as $slug => $definition) {
            $plans[$slug] = Plan::updateOrCreate(
                ['slug' => $slug],
                array_replace([
                    'currency' => 'INR',
                    'ai_enabled' => true,
                    'post_generation_enabled' => true,
                    'image_generation_enabled' => true,
                    'video_generation_enabled' => true,
                    'asset_downloads_enabled' => true,
                    'priority_queue_enabled' => false,
                    'priority_support_enabled' => false,
                    'multi_platform_publishing_enabled' => false,
                    'team_collaboration_enabled' => false,
                    'is_active' => true,
                    'is_public' => true,
                    'is_featured' => false,
                    'is_custom' => false,
                    'billing_type' => Plan::BILLING_TYPE_SUBSCRIPTION,
                ], $definition),
            );
        }

        Plan::whereNotIn('slug', array_keys($definitions))->update([
            'is_active' => false,
            'is_public' => false,
        ]);

        return $plans;
    }

    /**
     * @param  array<string, Plan>  $plans
     * @param  array<string, Country>  $countries
     */
    private function seedPlanPrices(array $plans, array $countries): void
    {
        $prices = [
            [Plan::FREE_TRIAL, 'IN', 'INR', '₹', 0],
            [Plan::FREE_TRIAL, 'US', 'USD', '$', 0],
            [Plan::FREE_TRIAL, 'GB', 'GBP', '£', 0],
            [Plan::FREE_TRIAL, 'EU', 'EUR', '€', 0],
            [Plan::FREE_TRIAL, 'OT', 'USD', '$', 0],
            [Plan::STARTER, 'IN', 'INR', '₹', 999],
            [Plan::STARTER, 'US', 'USD', '$', 19],
            [Plan::STARTER, 'GB', 'GBP', '£', 15],
            [Plan::STARTER, 'EU', 'EUR', '€', 19],
            [Plan::STARTER, 'OT', 'USD', '$', 19],
            [Plan::BUSINESS, 'IN', 'INR', '₹', 9999],
            [Plan::BUSINESS, 'US', 'USD', '$', 149],
            [Plan::BUSINESS, 'GB', 'GBP', '£', 119],
            [Plan::BUSINESS, 'EU', 'EUR', '€', 139],
            [Plan::BUSINESS, 'OT', 'USD', '$', 149],
        ];

        foreach ($prices as [$planSlug, $countryCode, $currency, $symbol, $amount]) {
            PlanPrice::updateOrCreate(
                [
                    'plan_id' => $plans[$planSlug]->id,
                    'country_id' => $countries[$countryCode]->id,
                    'region_code' => null,
                    'currency_code' => $currency,
                ],
                [
                    'currency_symbol' => $symbol,
                    'monthly_amount' => $amount,
                    'yearly_amount' => $amount * 10,
                    'is_public' => true,
                    'is_active' => true,
                    'metadata' => ['seeded_for' => 'ai_content_studio_pricing'],
                ],
            );
        }
    }

    /**
     * @param  array<string, Plan>  $plans
     */
    private function seedPlanFeatures(array $plans): void
    {
        $features = [
            Plan::FREE_TRIAL => [
                '1 project',
                '10 Creative Credits per month',
                '250 MB storage',
                'Video draft preview',
                'Download assets',
            ],
            Plan::STARTER => [
                '25 projects',
                '150 Creative Credits per month',
                '500 MB storage',
                'Generated video drafts',
                'Download assets',
            ],
            Plan::BUSINESS => [
                '500 projects',
                '3,000 Creative Credits per month',
                '5 GB storage',
                'Generated video drafts',
                'Download assets',
                'Priority support',
            ],
        ];

        foreach ($features as $slug => $labels) {
            $plan = $plans[$slug];

            PlanFeature::where('plan_id', $plan->id)
                ->whereNotIn('label', $labels)
                ->delete();

            foreach ($labels as $index => $label) {
                PlanFeature::updateOrCreate(
                    ['plan_id' => $plan->id, 'label' => $label],
                    [
                        'description' => null,
                        'is_available' => true,
                        'is_highlighted' => $index < 3,
                        'display_order' => $index,
                    ],
                );
            }
        }
    }

    private function seedChannels(): void
    {
        $channels = [
            ['LinkedIn', 'linkedin', '#0A66C2', 3000, 3000, ['#linkedin', '#thoughtleadership'], 1, 60, 'Professional', '1.91:1', 3000, 10],
            ['Instagram', 'instagram', '#E4405F', 2200, 2200, ['#instagram', '#reels'], 5, 90, 'Visual and concise', '4:5', 2200, 20],
            ['Facebook', 'facebook', '#1877F2', 63206, 63206, ['#facebook', '#community'], 5, 240, 'Conversational', '1.91:1', 63206, 30],
            ['X', 'x', '#111111', 280, 280, ['#x', '#update'], 4, 140, 'Direct', '16:9', 280, 40],
            ['TikTok', 'tiktok', '#111111', 2200, 2200, ['#tiktok', '#shortvideo'], 1, 60, 'High-energy', '9:16', 2200, 50],
            ['YouTube Shorts', 'youtube-shorts', '#FF0000', 5000, 100, ['#shorts', '#youtube'], 1, 60, 'Clear and punchy', '9:16', 5000, 60],
            ['Pinterest', 'pinterest', '#E60023', 500, 500, ['#pinterest', '#ideas'], 5, 60, 'Inspirational', '2:3', 500, 70],
            ['Threads', 'threads', '#111111', 500, 500, ['#threads', '#conversation'], 1, 60, 'Conversational', '1:1', 500, 80],
        ];

        foreach ($channels as [$name, $slug, $color, $characterLimit, $captionLimit, $hashtags, $imageCount, $videoDuration, $tone, $aspectRatio, $descriptionLimit, $displayOrder]) {
            $channel = Channel::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'color' => $color,
                    'character_limit' => $characterLimit,
                    'caption_limit' => $captionLimit,
                    'recommended_hashtags' => $hashtags,
                    'recommended_image_count' => $imageCount,
                    'recommended_video_duration_seconds' => $videoDuration,
                    'recommended_tone' => $tone,
                    'aspect_ratio' => $aspectRatio,
                    'description_limit' => $descriptionLimit,
                    'display_order' => $displayOrder,
                    'status' => Channel::STATUS_ACTIVE,
                ],
            );

            foreach ([
                'character_limit' => $characterLimit,
                'caption_limit' => $captionLimit,
                'recommended_hashtags' => $hashtags,
                'recommended_image_count' => $imageCount,
                'recommended_video_duration_seconds' => $videoDuration,
                'recommended_tone' => $tone,
                'aspect_ratio' => $aspectRatio,
                'description_limit' => $descriptionLimit,
            ] as $key => $value) {
                $channel->settings()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => ['value' => $value],
                        'value_type' => is_array($value) ? 'array' : (is_int($value) ? 'integer' : 'string'),
                        'is_public' => true,
                        'display_order' => array_search($key, array_keys([
                            'character_limit' => true,
                            'caption_limit' => true,
                            'recommended_hashtags' => true,
                            'recommended_image_count' => true,
                            'recommended_video_duration_seconds' => true,
                            'recommended_tone' => true,
                            'aspect_ratio' => true,
                            'description_limit' => true,
                        ]), true) ?: 0,
                    ],
                );
            }
        }

        Channel::whereNotIn('slug', array_column($channels, 1))->update(['status' => Channel::STATUS_INACTIVE]);
    }

    private function seedCompanyWorkspace(User $companyAdmin, Plan $plan): Workspace
    {
        $workspace = Workspace::updateOrCreate(
            ['slug' => 'acme-content-studio'],
            [
                'owner_id' => $companyAdmin->id,
                'name' => 'Acme Content Studio',
                'company_email' => 'admin@acme.test',
                'company_website' => 'https://acme.test',
                'country_code' => 'IN',
                'currency_code' => 'INR',
                'billing_email' => 'admin@acme.test',
                'billing_country_code' => 'IN',
                'billing_currency_code' => 'INR',
                'billing_name' => 'Acme Content Studio',
                'status' => 'active',
                'plan_name' => $plan->name,
                'max_users' => $plan->max_users ?? 1,
                'max_projects' => $plan->max_projects ?? 1,
                'monthly_ai_credits' => $plan->monthly_ai_credits ?? 10,
                'max_storage_mb' => $plan->max_storage_mb ?? 250,
                'max_generated_assets' => $plan->max_generated_assets ?? 10,
                'max_video_minutes' => $plan->max_video_minutes ?? 1,
                'ai_enabled' => $plan->ai_enabled,
                'company_profile_completed_at' => now(),
            ],
        );

        $workspace->users()->syncWithoutDetaching([
            $companyAdmin->id => ['role' => User::ROLE_COMPANY_ADMIN],
        ]);

        return $workspace;
    }
}
