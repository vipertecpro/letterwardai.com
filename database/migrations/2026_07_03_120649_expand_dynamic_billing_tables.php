<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'short_description')) {
                $table->string('short_description')->nullable()->after('slug');
            }

            if (! Schema::hasColumn('plans', 'badge_label')) {
                $table->string('badge_label')->nullable()->after('description');
            }

            if (! Schema::hasColumn('plans', 'display_order')) {
                $table->integer('display_order')->default(0)->index()->after('badge_label');
            }

            if (! Schema::hasColumn('plans', 'is_public')) {
                $table->boolean('is_public')->default(true)->index()->after('is_active');
            }

            if (! Schema::hasColumn('plans', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->index()->after('is_public');
            }

            if (! Schema::hasColumn('plans', 'billing_type')) {
                $table->string('billing_type', 40)->default('subscription')->index()->after('is_custom');
            }

            foreach ([
                'trial_days' => ['unsignedSmallInteger', 'currency'],
                'max_generated_assets' => ['unsignedInteger', 'max_storage_mb'],
                'max_video_minutes' => ['unsignedInteger', 'max_generated_assets'],
            ] as $column => [$type, $after]) {
                if (! Schema::hasColumn('plans', $column)) {
                    $table->{$type}($column)->nullable()->after($after);
                }
            }

            foreach ([
                'post_generation_enabled' => true,
                'image_generation_enabled' => true,
                'video_generation_enabled' => true,
                'asset_downloads_enabled' => true,
                'priority_queue_enabled' => false,
                'priority_support_enabled' => false,
                'multi_platform_publishing_enabled' => false,
                'team_collaboration_enabled' => false,
            ] as $column => $default) {
                if (! Schema::hasColumn('plans', $column)) {
                    $table->boolean($column)->default($default)->after('ai_enabled');
                }
            }
        });

        Schema::table('countries', function (Blueprint $table) {
            if (! Schema::hasColumn('countries', 'display_order')) {
                $table->integer('display_order')->default(0)->index()->after('is_default');
            }
        });

        Schema::table('plan_prices', function (Blueprint $table) {
            if (! Schema::hasColumn('plan_prices', 'monthly_compare_at_amount')) {
                $table->unsignedInteger('monthly_compare_at_amount')->nullable()->after('yearly_amount');
            }

            if (! Schema::hasColumn('plan_prices', 'yearly_compare_at_amount')) {
                $table->unsignedInteger('yearly_compare_at_amount')->nullable()->after('monthly_compare_at_amount');
            }

            if (! Schema::hasColumn('plan_prices', 'stripe_monthly_price_active')) {
                $table->boolean('stripe_monthly_price_active')->default(false)->index()->after('stripe_monthly_price_id');
            }

            if (! Schema::hasColumn('plan_prices', 'stripe_yearly_price_active')) {
                $table->boolean('stripe_yearly_price_active')->default(false)->index()->after('stripe_yearly_price_id');
            }

            if (! Schema::hasColumn('plan_prices', 'is_public')) {
                $table->boolean('is_public')->default(true)->index()->after('is_active');
            }
        });

        Schema::table('company_subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('company_subscriptions', 'price_snapshot')) {
                $table->unsignedInteger('price_snapshot')->nullable()->after('plan_name_snapshot');
            }

            if (! Schema::hasColumn('company_subscriptions', 'currency_symbol')) {
                $table->string('currency_symbol', 8)->nullable()->after('currency_code');
            }

            if (! Schema::hasColumn('company_subscriptions', 'billing_country_code')) {
                $table->char('billing_country_code', 2)->nullable()->after('currency_symbol');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['price_snapshot', 'currency_symbol', 'billing_country_code']);
        });

        Schema::table('plan_prices', function (Blueprint $table) {
            $table->dropColumn([
                'monthly_compare_at_amount',
                'yearly_compare_at_amount',
                'stripe_monthly_price_active',
                'stripe_yearly_price_active',
                'is_public',
            ]);
        });

        Schema::table('countries', function (Blueprint $table) {
            $table->dropColumn('display_order');
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn([
                'short_description',
                'badge_label',
                'display_order',
                'is_public',
                'is_featured',
                'billing_type',
                'trial_days',
                'max_generated_assets',
                'max_video_minutes',
                'post_generation_enabled',
                'image_generation_enabled',
                'video_generation_enabled',
                'asset_downloads_enabled',
                'priority_queue_enabled',
                'priority_support_enabled',
                'multi_platform_publishing_enabled',
                'team_collaboration_enabled',
            ]);
        });
    }
};
