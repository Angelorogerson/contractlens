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
        Schema::create('consumer_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->constrained()->cascadeOnDelete();
            // Locations sind case-sensitiv (Pfade): MariaDB braucht dafür eine binäre Kollation,
            // Postgres und SQLite vergleichen Text ohnehin genau
            $prefix = $table->string('location_prefix', 512);

            if (in_array(Schema::getConnection()->getDriverName(), ['mariadb', 'mysql'], true)) {
                $prefix->collation('utf8mb4_bin');
            }

            $table->timestamps();

            $table->unique(['consumer_id', 'location_prefix']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consumer_usages');
    }
};
