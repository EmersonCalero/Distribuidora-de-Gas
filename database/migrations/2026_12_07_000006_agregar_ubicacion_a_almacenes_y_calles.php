<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ubicación (latitud y longitud) de cada almacén y de cada calle: una calle nueva se ubica
 * en el mapa y se asigna a la zona del almacén que tiene más cerca.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('almacenes', function (Blueprint $table) {
            $table->decimal('latitud', 10, 7)->nullable()->after('zonas');
            $table->decimal('longitud', 10, 7)->nullable()->after('latitud');
        });

        Schema::table('calles', function (Blueprint $table) {
            $table->decimal('latitud', 10, 7)->nullable()->after('zona');
            $table->decimal('longitud', 10, 7)->nullable()->after('latitud');
        });
    }

    public function down(): void
    {
        Schema::table('calles', fn (Blueprint $table) => $table->dropColumn(['latitud', 'longitud']));
        Schema::table('almacenes', fn (Blueprint $table) => $table->dropColumn(['latitud', 'longitud']));
    }
};
