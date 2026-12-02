<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol')->default('almacenero')->after('email');
        });

        // El primer usuario (administrador existente) conserva todos los permisos
        $primero = DB::table('users')->orderBy('id')->value('id');
        if ($primero) {
            DB::table('users')->where('id', $primero)->update(['rol' => 'admin']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('rol');
        });
    }
};
