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
            $table->char('country_code', 2)->nullable()->after('company_website');
            $table->char('currency_code', 3)->nullable()->after('country_code');
            $table->char('billing_country_code', 2)->nullable()->after('billing_email');
            $table->char('billing_currency_code', 3)->nullable()->after('billing_country_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn([
                'country_code',
                'currency_code',
                'billing_country_code',
                'billing_currency_code',
            ]);
        });
    }
};
