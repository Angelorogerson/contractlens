<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rohdateien für CONTRACTLENS_SPEC_STORE=database (ADR 0003). Mit dem Standard `disk` bleibt die Tabelle leer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spec_files', function (Blueprint $table) {
            $table->string('path', 255)->primary();
            $table->longText('content');   // gzip + base64
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spec_files');
    }
};
