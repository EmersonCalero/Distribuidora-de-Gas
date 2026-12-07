<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'email', 'password', 'rol', 'empleado_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }

    // Ficha de empleado vinculada (el repartidor ve solo las rutas donde es el conductor)
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    // Página a la que entra cada rol al iniciar sesión
    // Página de inicio de cada rol; si le quitaron ese permiso, la primera página que sí puede ver
    public function rutaInicio(): string
    {
        $preferida = match ($this->rol) {
            'vendedora' => 'pedidos',
            'repartidor' => 'rutas',
            'almacenero' => 'stock',
            default => 'clientes',
        };

        $paginas = [$preferida => $preferida === 'vehiculos' ? 'motos' : $preferida,
            'pedidos' => 'pedidos', 'clientes' => 'clientes', 'caja' => 'caja', 'rutas' => 'rutas', 'entregas' => 'entregas',
            'stock' => 'stock', 'balones' => 'balones', 'compras' => 'compras', 'almacenes' => 'almacenes',
            'proveedores' => 'proveedores', 'vehiculos' => 'motos', 'empleados' => 'empleados', 'usuarios' => 'usuarios'];

        foreach ($paginas as $ruta => $permiso) {
            if (\App\Support\Permisos::permite($this, $permiso.'.ver')) {
                return $ruta.'.index';
            }
        }

        return 'entregas.index';
    }
}
