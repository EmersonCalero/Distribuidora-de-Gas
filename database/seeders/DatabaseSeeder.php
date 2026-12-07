<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Solo crea las cuentas de login. Los datos de la empresa (balones, clientes, pedidos, caja...)
     * se cargan importando Datos_prueba_distribuidora_gas.sql en phpMyAdmin, y después se
     * registran desde el sistema.
     */
    public function run(): void
    {
        if (! User::where('rol', 'admin')->exists()) {
            User::create([
                'name' => 'Administrador',
                'email' => 'admin@distribuidora.test',
                'password' => 'cambiar-esta-clave',
                'rol' => 'admin',
            ]);
        }

        $this->call(UsuarioSeeder::class);
    }
}
