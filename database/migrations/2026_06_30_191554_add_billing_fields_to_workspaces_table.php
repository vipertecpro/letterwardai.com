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
        Schema::table('workspaces', function (Blueprint $table) {
            $table->string('stripe_customer_id')->nullable()->after('company_website')->index();
            $table->string('billing_email')->nullable()->after('stripe_customer_id');
            $table->string('billing_name')->nullable()->after('billing_email');
            $table->json('billing_address')->nullable()->after('billing_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropIndex(['stripe_customer_id']);
            $table->dropColumn([
                'stripe_customer_id',
                'billing_email',
                'billing_name',
                'billing_address',
            ]);
        });
    }
};
