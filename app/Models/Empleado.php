<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empleado extends Model
{
    protected $table = 'empleados';

    protected $fillable = ['usuario_id', 'almacen_id', 'turno', 'cargo', 'hora_ingreso', 'hora_salida', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    // Sede donde trabaja
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    public function rutas(): HasMany
    {
        return $this->hasMany(RutaEntrega::class);
    }
}