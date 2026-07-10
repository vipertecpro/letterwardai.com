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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 40)->default('team_member')->after('password')->index();
            $table->string('status', 40)->default('active')->after('role')->index();
            $table->foreignId('invited_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('last_login_at')->nullable()->after('invited_by');
        });

        Schema::table('workspaces', function (Blueprint $table) {
            $table->string('plan_name')->default('Starter')->after('status');
            $table->unsignedInteger('max_users')->default(5)->after('plan_name');
            $table->unsignedInteger('max_projects')->default(10)->after('max_users');
            $table->unsignedInteger('monthly_ai_credits')->default(100)->after('max_projects');
            $table->unsignedInteger('max_storage_mb')->default(1024)->after('monthly_ai_credits');
            $table->unsignedInteger('max_generated_assets')->nullable()->after('max_storage_mb');
            $table->unsignedInteger('max_video_minutes')->nullable()->after('max_generated_assets');
            $table->boolean('ai_enabled')->default(true)->after('max_storage_mb');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn([
                'plan_name',
                'max_users',
                'max_projects',
                'monthly_ai_credits',
                'max_storage_mb',
                'max_generated_assets',
                'max_video_minutes',
                'ai_enabled',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_by');
            $table->dropColumn(['role', 'status', 'last_login_at']);
        });
    }
};
