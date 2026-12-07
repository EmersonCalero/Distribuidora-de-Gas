<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /**
     * Una cuenta de prueba por rol. Si ya existe alguna cuenta con ese rol (por ejemplo, porque
     * le cambiaste el correo y la contraseña con tinker), no se crea otra ni se toca la existente.
     */
    public function run(): void
    {
        $cuentas = [
            'almacenero' => ['name' => 'Almacenero', 'email' => 'almacenero@distribuidora.test'],
            'vendedora'  => ['name' => 'Vendedora', 'email' => 'vendedora@distribuidora.test'],
            'repartidor' => ['name' => 'Repartidor', 'email' => 'repartidor@distribuidora.test'],
        ];

        foreach ($cuentas as $rol => $datos) {
            if (User::where('rol', $rol)->exists()) {
                continue;
            }

            // La contraseña se guarda cifrada sola (cast 'hashed'); no usar Hash::make aquí
            User::create($datos + ['password' => 'password', 'rol' => $rol]);
        }
    }
}
