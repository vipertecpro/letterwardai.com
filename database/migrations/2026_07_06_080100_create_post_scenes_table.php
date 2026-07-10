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
        Schema::create('post_scenes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('scene_order');
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('image_prompt');
            $table->text('on_screen_text')->nullable();
            $table->text('caption')->nullable();
            $table->string('visual_style')->nullable();
            $table->timestamps();

            $table->unique(['post_id', 'scene_order']);
            $table->index('post_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_scenes');
    }
};
