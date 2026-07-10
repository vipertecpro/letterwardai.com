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
        Schema::table('posts', function (Blueprint $table): void {
            $table->text('error_message')->nullable()->after('status');
            $table->string('image_status')->default('not_started')->after('error_message');
            $table->text('image_error_message')->nullable()->after('image_status');

            $table->index(['project_id', 'image_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropIndex(['project_id', 'image_status']);
            $table->dropColumn(['error_message', 'image_status', 'image_error_message']);
        });
    }
};
