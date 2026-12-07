<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una misma persona puede ser cliente en su casa y en su negocio: son dos clientes
 * (cada uno con su dirección, zona y pedidos) que comparten la misma persona (DNI y teléfono).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->index('usuario_id');            // la clave foránea necesita un índice propio
            $table->dropUnique(['usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->unique('usuario_id');
            $table->dropIndex(['usuario_id']);
        });
    }
};
