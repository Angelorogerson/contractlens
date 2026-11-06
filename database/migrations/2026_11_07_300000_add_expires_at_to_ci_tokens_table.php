<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Funktion 11: Ablaufdatum für CI-Tokens. Bestehende Tokens behalten `null` und bleiben unbefristet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ci_tokens', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('revoked_at');
        });
    }

    public function down(): void
    {
        Schema::table('ci_tokens', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });
    }
};
