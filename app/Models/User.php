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
    public function rutaInicio(): string
    {
        return match ($this->rol) {
            'vendedora' => 'pedidos.index',
            'repartidor' => 'rutas.index',
            'almacenero' => 'stock.index',
            default => 'clientes.index',
        };
    }
}
