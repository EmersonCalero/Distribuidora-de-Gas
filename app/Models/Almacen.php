<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Almacen extends Model
{
    protected $table = 'almacenes';

    protected $fillable = ['nombre', 'direccion', 'capacidad', 'zonas', 'latitud', 'longitud'];

    // Zonas que atiende la sede, como lista
    public function listaZonas(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->zonas))));
    }

    // Sede que atiende una zona de la ciudad (null si ninguna la tiene registrada)
    public static function sedeParaZona(?string $zona): ?self
    {
        $zona = mb_strtolower(trim((string) $zona));

        return $zona === '' ? null : static::all()->first(
            fn (Almacen $a) => in_array($zona, array_map('mb_strtolower', $a->listaZonas()), true)
        );
    }

    // Almacén más cercano a un punto del mapa (solo los que tienen su ubicación registrada)
    public static function masCercano(float $lat, float $lon): ?self
    {
        return static::whereNotNull('latitud')->whereNotNull('longitud')->get()
            ->sortBy(fn (Almacen $a) => static::distanciaKm($lat, $lon, (float) $a->latitud, (float) $a->longitud))
            ->first();
    }

    // Distancia en línea recta entre dos puntos (fórmula de Haversine)
    public static function distanciaKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    // Nombre corto para tablas: "Almacén N°1"
    public function nombreCorto(): string
    {
        return trim(explode(' - ', $this->nombre)[0]);
    }

    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class);
    }

    public function balones(): BelongsToMany
    {
        return $this->belongsToMany(Balon::class, 'stock_balones')
            ->withPivot('stock_llenos', 'stock_vacios')
            ->withTimestamps();
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(StockBalon::class);
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }
}
