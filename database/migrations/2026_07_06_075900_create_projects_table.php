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
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('target_platform')->nullable();
            $table->string('tone')->nullable();
            $table->string('status')->default('draft');
            $table->string('current_step')->default('project');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'created_at']);
            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'deleted_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
