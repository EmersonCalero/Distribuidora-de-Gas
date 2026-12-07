<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = ['usuario_id', 'tipo_cliente', 'nombre_comercial', 'ruc', 'es_frecuente', 'zona', 'direccion', 'dia_compra_habitual', 'notas', 'activo'];

    protected $casts = ['es_frecuente' => 'boolean', 'activo' => 'boolean'];

    // Cómo se reconoce al cliente: el negocio ("Pollería Capital") o la persona ("Mamani Torres, Gladys")
    public function nombreMostrar(): string
    {
        return $this->nombre_comercial
            ?: trim(($this->usuario?->apellido ?? '').', '.($this->usuario?->nombre ?? ''), ', ');
    }

    // Persona de contacto (encargado del negocio o el mismo cliente)
    public function contacto(): string
    {
        return trim(($this->usuario?->nombre ?? '').' '.($this->usuario?->apellido ?? ''));
    }

    // Lo que este cliente suele pedir: el balón y la cantidad que más repite (entre empates, lo más reciente)
    public function pedidoHabitual(): ?array
    {
        $fila = $this->pedidos()
            ->where('estado', '!=', 'cancelado')
            ->selectRaw('balon_id, cantidad, COUNT(*) as veces, MAX(created_at) as ultima')
            ->groupBy('balon_id', 'cantidad')
            ->orderByDesc('veces')->orderByDesc('ultima')
            ->first();

        return $fila ? ['balon_id' => $fila->balon_id, 'cantidad' => $fila->cantidad, 'veces' => (int) $fila->veces] : null;
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }
}
