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
            $table->string('company_email')->nullable()->after('slug');
            $table->string('company_phone', 40)->nullable()->after('company_email');
            $table->string('company_website')->nullable()->after('company_phone');
            $table->string('status', 40)->default('active')->after('company_website');
            $table->timestamp('company_profile_completed_at')->nullable()->after('status');

            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn([
                'company_email',
                'company_phone',
                'company_website',
                'status',
                'company_profile_completed_at',
            ]);
        });
    }
};
