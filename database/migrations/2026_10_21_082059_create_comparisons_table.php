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
        Schema::create('comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_id')->constrained()->cascadeOnDelete();
            $table->foreignId('base_version_id')->constrained('api_versions')->cascadeOnDelete();
            $table->foreignId('target_version_id')->constrained('api_versions')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('verdict', 10)->nullable();
            $table->unsignedInteger('breaking_count')->default(0);
            $table->unsignedInteger('potential_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['api_id', 'created_at']);
            $table->unique(['base_version_id', 'target_version_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comparisons');
    }
};
