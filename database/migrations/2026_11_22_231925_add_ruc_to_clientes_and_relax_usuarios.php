<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->char('ruc', 11)->nullable()->unique()->after('tipo_cliente');
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->enum('genero', ['M', 'F'])->nullable()->change();
            $table->date('fecha_nacimiento')->nullable()->change();
            $table->string('email', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn('ruc');
        });
    }
};