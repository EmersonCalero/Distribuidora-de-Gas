<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quién tomó el pedido: la cuenta que inició sesión (recepcionista o el dueño).
 * El dueño no tiene ficha de empleado, por eso empleado_id pasa a ser opcional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->unsignedBigInteger('empleado_id')->nullable()->change();
            $table->foreignId('registrado_por')->nullable()->after('empleado_id')
                ->constrained('users')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registrado_por');
            $table->unsignedBigInteger('empleado_id')->nullable(false)->change();
        });
    }
};
