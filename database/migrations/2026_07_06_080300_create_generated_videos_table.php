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
        Schema::create('generated_videos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('aspect_ratio')->nullable();
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->string('caption_style')->nullable();
            $table->boolean('include_captions')->default(true);
            $table->boolean('include_music')->default(false);
            $table->boolean('include_voiceover')->default(false);
            $table->string('video_path')->nullable();
            $table->string('video_url')->nullable();
            $table->string('status')->default('draft');
            $table->text('error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['post_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generated_videos');
    }
};
