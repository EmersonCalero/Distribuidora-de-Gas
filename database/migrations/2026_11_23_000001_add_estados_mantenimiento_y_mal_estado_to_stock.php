<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_balones', function (Blueprint $table) {
            $table->unsignedInteger('stock_mantenimiento')->default(0)->after('stock_vacios');
            $table->unsignedInteger('stock_mal_estado')->default(0)->after('stock_mantenimiento');
        });

        DB::statement("ALTER TABLE movimientos_stock MODIFY estado_balon ENUM('lleno','vacio','mantenimiento','mal_estado') NOT NULL");
        DB::statement("ALTER TABLE movimientos_stock MODIFY motivo ENUM('compra','pedido','devolucion','ajuste','cambio_estado') NOT NULL");
    }

    public function down(): void
    {
        Schema::table('stock_balones', function (Blueprint $table) {
            $table->dropColumn(['stock_mantenimiento', 'stock_mal_estado']);
        });

        DB::statement("ALTER TABLE movimientos_stock MODIFY estado_balon ENUM('lleno','vacio') NOT NULL");
        DB::statement("ALTER TABLE movimientos_stock MODIFY motivo ENUM('compra','pedido','devolucion','ajuste') NOT NULL");
    }
};
