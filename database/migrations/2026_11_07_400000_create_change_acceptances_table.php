<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * K16 / Funktion 7: Akzeptanzen in Folgevergleiche und CI übernehmen – nur per Opt-in je API.
 *
 * - `apis.carry_acceptances` (Standard aus): ohne Opt-in bleibt alles wie bisher (E-33/E-37).
 * - `change_acceptances`: Signatur-Akzeptanz je API (sha256 über Regelcode, Ort, vorher, nachher).
 *   Eine Zeile je (API, Signatur); erneutes Akzeptieren nach Widerruf oder Ablauf aktualisiert sie.
 * - `changes.carried_acceptance_id`: markiert eine Akzeptanz, die aus einer Signatur übernommen wurde
 *   (null = direkt im Vergleich gesetzt oder offen). Direkte Akzeptanzen werden nie überschrieben.
 *
 * Additiv und rückrollbar: down() entfernt nur, was up() angelegt hat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apis', function (Blueprint $table) {
            $table->boolean('carry_acceptances')->default(false)->after('ai_opt_in');
        });

        Schema::create('change_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_id')->constrained()->cascadeOnDelete();
            $table->char('signature', 64);
            $table->string('code', 3);
            $table->string('display_location', 1024);
            $table->string('reason', 500);
            $table->timestamp('accepted_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('source_change_id')->nullable()->constrained('changes')->nullOnDelete();
            $table->timestamps();

            $table->unique(['api_id', 'signature']);
        });

        Schema::table('changes', function (Blueprint $table) {
            $table->foreignId('carried_acceptance_id')->nullable()->after('accepted_reason')
                ->constrained('change_acceptances')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Übernommene Akzeptanzen wären ohne die Spalte nicht mehr von direkten zu unterscheiden: wieder öffnen
        DB::table('changes')->whereNotNull('carried_acceptance_id')
            ->update(['accepted_at' => null, 'accepted_reason' => null]);

        Schema::table('changes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('carried_acceptance_id');
        });

        Schema::dropIfExists('change_acceptances');

        Schema::table('apis', function (Blueprint $table) {
            $table->dropColumn('carry_acceptances');
        });
    }
};
