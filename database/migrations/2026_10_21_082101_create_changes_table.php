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
        Schema::create('changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comparison_id')->constrained()->cascadeOnDelete();
            $table->string('rule', 50);
            $table->string('code', 3);
            $table->string('severity', 20);
            $table->string('location', 1024);
            $table->string('display_location', 1024);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('accepted_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['comparison_id', 'severity']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('changes');
    }
};
