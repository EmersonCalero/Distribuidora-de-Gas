<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RutaEntrega extends Model
{
    protected $table = 'rutas_entrega';

    protected $fillable = [
        'numero_ruta', 'zona', 'almacen_id', 'ubicaciones_incluidas', 'ruta_sugerida', 'sugerida_por', 'sugerida_en', 'vehiculo_id', 'empleado_id',
        'estado', 'fecha_inicio', 'fecha_fin', 'pedidos_planificados', 'pedidos_completados',
    ];

    protected $casts = ['fecha_inicio' => 'datetime', 'fecha_fin' => 'datetime', 'sugerida_en' => 'datetime'];

    // Sede de la que sale la ruta
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function sugeridaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sugerida_por');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'ruta_id');
    }

    /**
     * Carga de la ruta en la moto: los balones de 10 kg van de N en N por viaje
     * (lo que diga la moto, normalmente 2) y cada balón de 45 kg va solo.
     */
    public function carga(?int $porViaje = null): array
    {
        $pedidos = $this->relationLoaded('pedidos') ? $this->pedidos : $this->pedidos()->with('balon')->get();

        $grandes = (int) $pedidos->filter(fn (Pedido $p) => (float) $p->balon?->capacidad_kg > 15)->sum('cantidad');
        $chicos = (int) $pedidos->sum('cantidad') - $grandes;
        $porViaje = max(1, (int) ($porViaje ?? $this->vehiculo?->capacidad_balones ?? 2));

        return [
            'chicos'  => $chicos,
            'grandes' => $grandes,
            'viajes'  => $grandes + (int) ceil($chicos / $porViaje),
        ];
    }

    // "3 de 10 kg + 1 de 45 kg · 3 viajes"
    public function textoCarga(?int $porViaje = null): string
    {
        $c = $this->carga($porViaje);
        $partes = array_filter([
            $c['chicos'] ? $c['chicos'].' de 10 kg' : null,
            $c['grandes'] ? $c['grandes'].' de 45 kg' : null,
        ]);

        return $partes ? implode(' + ', $partes).' · '.$c['viajes'].' '.($c['viajes'] === 1 ? 'viaje' : 'viajes') : 'Sin balones';
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(Entrega::class, 'ruta_id');
    }
}
