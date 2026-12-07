<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class Calle extends Model
{
    protected $table = 'calles';

    protected $fillable = ['nombre', 'zona', 'latitud', 'longitud'];

    /**
     * Saca el nombre de la calle de una dirección:
     * "Jr. Vilcanota 122 (frente al mercado)" -> "Jr. Vilcanota"
     */
    public static function calleDeDireccion(?string $direccion): string
    {
        $texto = trim((string) $direccion);
        // Se corta en el número de casa, coma, paréntesis, guion, "s/n" o "Mz." ("25 de Julio" no es número de casa)
        $texto = preg_split('/\s*(?:(?:N[°º]\s*)?\d+(?!\d|\s+de\b)|,|\(|\s-\s|\bs\/n\b|\bmz\.?\s)/iu', $texto)[0] ?? '';

        return trim($texto);
    }

    // "Jirón Kiteni", "jr kiteni" y "Jr. Kiteni" se comparan igual
    public static function normalizar(string $texto): string
    {
        $texto = Str::lower(Str::ascii($texto));
        $texto = str_replace('.', ' ', $texto);
        // Se quitan los prefijos (también juntos: "Prol. Av. Miguel Grau")
        do {
            $antes = $texto;
            $texto = preg_replace('/^\s*(jiron|jr|avenida|av|calle|ca|pasaje|psje|prolongacion|prol|urbanizacion|urb)\b/', '', $texto);
        } while ($texto !== $antes);
        $texto = preg_replace('/\b(general|gral)\b/', 'general', $texto);

        return trim(preg_replace('/\s+/', ' ', $texto));
    }

    /** Zona de la ciudad según la calle de la dirección (null si la calle no está registrada). */
    public static function zonaDeDireccion(?string $direccion): ?string
    {
        $calle = static::normalizar(static::calleDeDireccion($direccion));

        if ($calle === '') {
            return null;
        }

        return static::all()->first(fn (Calle $c) => static::normalizar($c->nombre) === $calle)?->zona;
    }

    /**
     * Zona de una dirección. Si la calle no está registrada, se busca en el mapa (OpenStreetMap)
     * y se asigna a la zona del almacén más cercano; la calle queda guardada para la próxima vez.
     * Devuelve null si no hay internet o el mapa no conoce la calle (entonces se elige a mano).
     */
    public static function detectar(?string $direccion): ?string
    {
        if ($zona = static::zonaDeDireccion($direccion)) {
            return $zona;
        }

        $nombre = static::calleDeDireccion($direccion);
        if (mb_strlen($nombre) < 4 || ! ($punto = static::ubicar($nombre))) {
            return null;
        }

        $sede = Almacen::masCercano($punto['lat'], $punto['lon']);
        $zona = $sede?->listaZonas()[0] ?? null;
        if (! $zona) {
            return null;
        }

        static::firstOrCreate(
            ['nombre' => mb_substr($nombre, 0, 120)],
            ['zona' => $zona, 'latitud' => $punto['lat'], 'longitud' => $punto['lon']]
        );

        return $zona;
    }

    /** Ubicación de una calle de Quillabamba en OpenStreetMap (servicio gratuito, sin clave). */
    public static function ubicar(string $calle): ?array
    {
        try {
            $respuesta = Http::timeout(6)
                ->withHeaders(['User-Agent' => 'DistribuidoraGas-Quillabamba/1.0 (proyecto academico)'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $calle . ', Quillabamba, Cusco, Peru',
                    'format' => 'jsonv2',
                    'limit' => 1,
                    'countrycodes' => 'pe',
                    // Solo dentro de la ciudad de Quillabamba
                    'viewbox' => '-72.72,-12.84,-72.67,-12.89',
                    'bounded' => 1,
                ]);
        } catch (\Throwable) {
            return null;   // sin internet: la recepcionista elige la zona a mano
        }

        $lugar = $respuesta->successful() ? ($respuesta->json()[0] ?? null) : null;

        return $lugar ? ['lat' => (float) $lugar['lat'], 'lon' => (float) $lugar['lon']] : null;
    }

    /** Si la calle no estaba registrada, se guarda con la zona que eligió la persona (para la próxima vez). */
    public static function aprender(?string $direccion, ?string $zona): void
    {
        $nombre = static::calleDeDireccion($direccion);

        if ($nombre === '' || blank($zona) || static::zonaDeDireccion($direccion) !== null) {
            return;
        }

        static::firstOrCreate(['nombre' => mb_substr($nombre, 0, 120)], ['zona' => trim($zona)]);
    }
}
