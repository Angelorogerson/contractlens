<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F9: Zeitpunkt, zu dem die Nutzung eines Consumers zuletzt gespeichert oder bestätigt wurde.
 * Additiv und nullable: bestehende Consumer gelten als „nie bestätigt“ (nur Hinweis, kein Einfluss aufs Urteil).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumers', function (Blueprint $table) {
            $table->timestamp('usage_confirmed_at')->nullable()->after('contact_note');
        });
    }

    public function down(): void
    {
        Schema::table('consumers', function (Blueprint $table) {
            $table->dropColumn('usage_confirmed_at');
        });
    }
};
