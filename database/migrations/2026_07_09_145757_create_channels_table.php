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
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo_path')->nullable();
            $table->string('color', 20)->nullable();
            $table->unsignedInteger('character_limit')->nullable();
            $table->unsignedInteger('caption_limit')->nullable();
            $table->json('recommended_hashtags')->nullable();
            $table->unsignedTinyInteger('recommended_image_count')->nullable();
            $table->unsignedSmallInteger('recommended_video_duration_seconds')->nullable();
            $table->string('recommended_tone')->nullable();
            $table->string('aspect_ratio', 20)->nullable();
            $table->unsignedInteger('description_limit')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->string('status', 40)->default('active');
            $table->boolean('future_api_credentials_enabled')->default(false);
            $table->boolean('future_oauth_enabled')->default(false);
            $table->boolean('future_auto_publishing_enabled')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['status', 'display_order']);
            $table->index('display_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
