<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\MovimientoStock;
use App\Models\StockBalon;
use Illuminate\Support\Facades\DB;

class StockService
{
    private const CAMPOS = [
        'lleno'         => 'stock_llenos',
        'vacio'         => 'stock_vacios',
        'mantenimiento' => 'stock_mantenimiento',
        'mal_estado'    => 'stock_mal_estado',
    ];

    /**
     * Aplica un movimiento al stock y lo registra (RN-01, RN-02, RN-03).
     * $d: balon_id, almacen_id, user_id, tipo (entrada|salida), estado_balon (lleno|vacio|mantenimiento|mal_estado),
     *     cantidad, motivo, y opcionalmente proveedor_id, pedido_id y observacion.
     */
    public function mover(array $d): MovimientoStock
    {
        return DB::transaction(function () use ($d) {
            $stock = StockBalon::where('balon_id', $d['balon_id'])
                ->where('almacen_id', $d['almacen_id'])
                ->lockForUpdate()
                ->first();

            $stock ??= StockBalon::create([
                'balon_id'     => $d['balon_id'],
                'almacen_id'   => $d['almacen_id'],
                'stock_llenos' => 0,
                'stock_vacios' => 0,
            ]);

            $campo = self::CAMPOS[$d['estado_balon']];
            $nuevo = $d['tipo'] === 'salida'
                ? $stock->{$campo} - $d['cantidad']
                : $stock->{$campo} + $d['cantidad'];

            if ($nuevo < 0) {
                throw new ReglaNegocioException(
                    'RN-01/RN-02: stock insuficiente; disponible '.$stock->{$campo}.', solicitado '.$d['cantidad'].'.'
                );
            }

            $stock->update([$campo => $nuevo]);

            return MovimientoStock::create($d);
        });
    }

    /** Pasa unidades de un estado a otro dentro del mismo almacén (por ejemplo, de lleno a mal_estado). */
    public function cambiarEstado(array $d): array
    {
        return DB::transaction(function () use ($d) {
            if ($d['desde'] === $d['hacia']) {
                throw new ReglaNegocioException('El estado de origen y el de destino deben ser distintos.');
            }

            $base = [
                'balon_id'    => $d['balon_id'],
                'almacen_id'  => $d['almacen_id'],
                'user_id'     => $d['user_id'],
                'cantidad'    => $d['cantidad'],
                'motivo'      => 'cambio_estado',
                'observacion' => $d['observacion'],
            ];

            return [
                $this->mover($base + ['tipo' => 'salida',  'estado_balon' => $d['desde']]),
                $this->mover($base + ['tipo' => 'entrada', 'estado_balon' => $d['hacia']]),
            ];
        });
    }
}
