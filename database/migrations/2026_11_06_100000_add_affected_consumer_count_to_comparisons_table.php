<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F13: Zahl der Consumer, die von offenen breaking oder potenziellen Änderungen betroffen sind.
 * Additiv und nullable: bestehende Vergleiche bleiben gültig (Anzeige entfällt, bis neu bewertet wird).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comparisons', function (Blueprint $table) {
            $table->unsignedInteger('affected_consumer_count')->nullable()->after('potential_count');
        });
    }

    public function down(): void
    {
        Schema::table('comparisons', function (Blueprint $table) {
            $table->dropColumn('affected_consumer_count');
        });
    }
};
