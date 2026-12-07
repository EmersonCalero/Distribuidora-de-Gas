<?php

namespace App\Support;

use App\Models\User;

/**
 * Lee config/permisos.php y responde si un usuario puede usar un botón o página.
 * Una lista puede tener roles, atajos de personas, correos, 'todos' y exclusiones con "!".
 */
class Permisos
{
    public static function permite(User $user, string $permiso): bool
    {
        // Se lee la lista completa: el nombre del permiso lleva punto (clientes.editar)
        $lista = config('permisos.permisos', [])[$permiso] ?? [];
        $yo = [strtolower($user->rol), strtolower((string) $user->email)];

        // Quitar a alguien tiene prioridad: '!recepcionista2'
        foreach ($lista as $quien) {
            if (str_starts_with($quien, '!') && in_array(static::resolver(substr($quien, 1)), $yo, true)) {
                return false;
            }
        }

        foreach ($lista as $quien) {
            if ($quien === 'todos' || (! str_starts_with($quien, '!') && in_array(static::resolver($quien), $yo, true))) {
                return true;
            }
        }

        return false;
    }

    // 'recepcionista1' -> su correo; un rol o correo se deja igual
    private static function resolver(string $quien): string
    {
        $quien = strtolower(trim($quien));

        return strtolower(config('permisos.personas', [])[$quien] ?? $quien);
    }

    /** Todos los nombres de permiso definidos (para registrar los Gates). */
    public static function nombres(): array
    {
        return array_keys(config('permisos.permisos', []));
    }
}
