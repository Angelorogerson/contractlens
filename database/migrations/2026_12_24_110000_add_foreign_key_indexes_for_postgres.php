<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MariaDB legt für jeden Fremdschlüssel selbst einen Index an, Postgres nicht. Ohne Index prüft
 * Postgres beim Löschen eines Kontos jede abhängige Tabelle vollständig.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'apis' => ['user_id'],
        'ci_tokens' => ['api_id'],
        'comparisons' => ['target_version_id'],
        'changes' => ['carried_acceptance_id'],
        'change_acceptances' => ['source_change_id'],
        'ai_notes' => ['consumer_id'],
    ];

    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::COLUMNS as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns): void {
                foreach ($columns as $column) {
                    $table->index($column);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::COLUMNS as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns): void {
                foreach ($columns as $column) {
                    $table->dropIndex([$column]);
                }
            });
        }
    }
};
