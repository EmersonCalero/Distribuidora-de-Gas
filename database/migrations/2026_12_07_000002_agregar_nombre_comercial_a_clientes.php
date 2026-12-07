<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nombre del negocio (pollería, restaurante, hostal...) para reconocer al cliente comercial,
 * y DNI opcional: quien llama a pedir para un negocio no siempre da su DNI.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('nombre_comercial', 150)->nullable()->after('tipo_cliente');
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->char('dni', 8)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->char('dni', 8)->nullable(false)->change();
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn('nombre_comercial');
        });
    }
};
