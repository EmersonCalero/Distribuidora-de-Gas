<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cada almacén es una sede que atiende su mitad de la ciudad:
 * tiene sus zonas, su recepcionista y sus repartidores. El pedido lo despacha
 * la sede que atiende la zona del cliente, y sus rutas salen de esa sede.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Zonas de la ciudad que atiende la sede, separadas por comas
        Schema::table('almacenes', function (Blueprint $table) {
            $table->string('zonas', 255)->nullable()->after('capacidad');
        });

        // Sede donde trabaja el empleado (recepcionista, repartidor...)
        Schema::table('empleados', function (Blueprint $table) {
            $table->foreignId('almacen_id')->nullable()->after('usuario_id')
                ->constrained('almacenes')->cascadeOnUpdate()->nullOnDelete();
        });

        // Sede que despacha el pedido
        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('almacen_id')->nullable()->after('balon_id')
                ->constrained('almacenes')->cascadeOnUpdate()->restrictOnDelete();
        });

        // Sede de la que sale la ruta
        Schema::table('rutas_entrega', function (Blueprint $table) {
            $table->foreignId('almacen_id')->nullable()->after('zona')
                ->constrained('almacenes')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rutas_entrega', fn (Blueprint $table) => $table->dropConstrainedForeignId('almacen_id'));
        Schema::table('pedidos', fn (Blueprint $table) => $table->dropConstrainedForeignId('almacen_id'));
        Schema::table('empleados', fn (Blueprint $table) => $table->dropConstrainedForeignId('almacen_id'));
        Schema::table('almacenes', fn (Blueprint $table) => $table->dropColumn('zonas'));
    }
};
