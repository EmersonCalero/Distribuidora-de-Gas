<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Moto lineal de reparto: es de una sede y la maneja un repartidor
class Vehiculo extends Model
{
    protected $table = 'vehiculos';

    // capacidad_balones = balones de 10 kg que lleva por viaje; un balón de 45 kg va solo
    protected $fillable = ['placa', 'marca', 'modelo', 'capacidad_balones', 'almacen_id', 'empleado_id', 'estado'];

    // Formatos de placa de moto en Perú: 1234-AB, AB-1234 y el nuevo ABC-1234
    public const FORMATO_PLACA = '/^(\d{4}-[A-Z0-9]{2}|[A-Z0-9]{2}-\d{4}|[A-Z]{3}-\d{4})$/';

    public function rutas(): HasMany
    {
        return $this->hasMany(RutaEntrega::class);
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    // Repartidor a cargo de la moto
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    // "Wanxin WX-150 A · 4521-1X"
    public function nombre(): string
    {
        return trim($this->marca.' '.$this->modelo).' · '.$this->placa;
    }

    // Pone la placa en mayúsculas y con guion: "4521 1x" -> "4521-1X"
    public static function normalizarPlaca(?string $placa): string
    {
        $p = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $placa));

        return match (true) {
            (bool) preg_match('/^\d{4}[A-Z0-9]{2}$/', $p) => substr($p, 0, 4).'-'.substr($p, 4),
            (bool) preg_match('/^[A-Z]{3}\d{4}$/', $p)    => substr($p, 0, 3).'-'.substr($p, 3),
            (bool) preg_match('/^[A-Z0-9]{2}\d{4}$/', $p) => substr($p, 0, 2).'-'.substr($p, 2),
            default => $p,
        };
    }
}
