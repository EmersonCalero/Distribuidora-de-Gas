<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // La contraseña se guarda cifrada sola (cast 'hashed'); no usar Hash::make aquí
        User::updateOrCreate(
            ['email' => 'almacenero@distribuidora.test'],
            ['name' => 'Almacenero', 'password' => 'password', 'rol' => 'almacenero']
        );
    }
}
