<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El reparto se hace en motos lineales: cada moto es de una sede y la maneja un repartidor.
// capacidad_balones pasa a significar "balones de 10 kg por viaje" (normalmente 2).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehiculos', function (Blueprint $table) {
            $table->foreignId('almacen_id')->nullable()->after('capacidad_balones')->constrained('almacenes')->nullOnDelete();
            $table->foreignId('empleado_id')->nullable()->unique()->after('almacen_id')->constrained('empleados')->nullOnDelete();
            $table->unsignedInteger('capacidad_balones')->default(2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('vehiculos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empleado_id');
            $table->dropConstrainedForeignId('almacen_id');
            $table->unsignedInteger('capacidad_balones')->default(null)->change();
        });
    }
};
