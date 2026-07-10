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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('price_monthly')->nullable();
            $table->unsignedInteger('price_yearly')->nullable();
            $table->string('currency', 3)->default('INR');
            $table->unsignedSmallInteger('trial_days')->nullable();
            $table->unsignedInteger('max_users')->nullable();
            $table->unsignedInteger('max_projects')->default(10);
            $table->unsignedInteger('monthly_ai_credits')->default(100);
            $table->unsignedInteger('max_storage_mb')->nullable();
            $table->unsignedInteger('max_generated_assets')->nullable();
            $table->unsignedInteger('max_video_minutes')->nullable();
            $table->boolean('ai_enabled')->default(true);
            $table->boolean('post_generation_enabled')->default(true);
            $table->boolean('image_generation_enabled')->default(true);
            $table->boolean('video_generation_enabled')->default(true);
            $table->boolean('asset_downloads_enabled')->default(true);
            $table->boolean('priority_queue_enabled')->default(false);
            $table->boolean('priority_support_enabled')->default(false);
            $table->boolean('multi_platform_publishing_enabled')->default(false);
            $table->boolean('team_collaboration_enabled')->default(false);
            $table->string('stripe_product_id')->nullable()->index();
            $table->string('stripe_monthly_price_id')->nullable()->index();
            $table->string('stripe_yearly_price_id')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_custom')->default(false)->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('company_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_name_snapshot');
            $table->string('status', 40)->index();
            $table->string('billing_cycle', 40)->default('monthly')->index();
            $table->string('provider', 40)->default('manual')->index();
            $table->string('stripe_customer_id')->nullable()->index();
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->string('stripe_price_id')->nullable()->index();
            $table->string('stripe_checkout_session_id')->nullable()->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable()->index();
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
            $table->index(['provider', 'status']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number')->unique();
            $table->string('provider', 40)->default('manual')->index();
            $table->string('provider_invoice_id')->nullable()->unique();
            $table->string('status', 40)->index();
            $table->string('currency', 3)->default('INR');
            $table->unsignedInteger('subtotal_amount')->default(0);
            $table->unsignedInteger('tax_amount')->nullable();
            $table->unsignedInteger('discount_amount')->nullable();
            $table->unsignedInteger('total_amount')->default(0);
            $table->string('hosted_invoice_url')->nullable();
            $table->string('invoice_pdf')->nullable();
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->string('billing_name')->nullable();
            $table->string('billing_email')->nullable();
            $table->json('billing_address')->nullable();
            $table->json('line_items')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
            $table->index(['provider', 'status']);
        });

        Schema::create('payment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 40)->default('manual')->index();
            $table->string('provider_payment_id')->nullable()->unique();
            $table->unsignedInteger('amount');
            $table->string('currency', 3)->default('INR');
            $table->string('payment_method', 40)->default('manual')->index();
            $table->string('transaction_reference')->nullable();
            $table->timestamp('payment_date')->nullable();
            $table->string('status', 40)->default('pending')->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
        });

        Schema::create('upgrade_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('current_plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->foreignId('requested_plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->string('requested_plan_name')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 40)->default('new')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
        });

        Schema::create('stripe_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_event_id')->unique();
            $table->string('event_type')->index();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->string('status', 40)->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stripe_webhook_events');
        Schema::dropIfExists('upgrade_requests');
        Schema::dropIfExists('payment_records');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('company_subscriptions');
        Schema::dropIfExists('plans');
    }
};
