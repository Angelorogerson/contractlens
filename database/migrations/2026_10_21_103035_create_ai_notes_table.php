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
        // 7.2.9 (O-05)
        Schema::create('ai_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comparison_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consumer_id')->constrained()->cascadeOnDelete();
            $table->char('input_hash', 64);
            $table->json('content');
            $table->string('model', 100);
            $table->timestamps();

            $table->unique(['comparison_id', 'consumer_id', 'input_hash']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_notes');
    }
};
