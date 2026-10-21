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
        Schema::create('api_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_id')->constrained()->cascadeOnDelete();
            $table->string('label', 50);
            $table->char('spec_hash', 64);
            $table->string('storage_path', 255);
            $table->string('openapi_version', 20)->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('error_message')->nullable();
            $table->json('fingerprints')->nullable();
            $table->unsignedInteger('operation_count')->default(0);
            $table->timestamps();

            $table->unique(['api_id', 'label']);
            $table->unique(['api_id', 'spec_hash']);
            $table->index(['api_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_versions');
    }
};
