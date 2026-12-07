<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Pedido;
use App\Models\RutaEntrega;
use App\Models\Vehiculo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RutaService
{
    /** Pedidos confirmados sin ruta; los clientes frecuentes primero (RN-08). */
    public function pedidosPorAsignar()
    {
        return Pedido::query()
            ->join('clientes', 'clientes.id', '=', 'pedidos.cliente_id')
            ->where('pedidos.estado', 'confirmado')
            ->whereNull('pedidos.ruta_id')
            ->orderByDesc('clientes.es_frecuente')
            ->orderBy('pedidos.created_at')
            ->select('pedidos.*')
            ->with(['cliente.usuario', 'almacen'])
            ->get();
    }

    /** RN-08: se prefiere una ruta planificada existente de la misma zona; si no hay, se crea. */
    public function asignar(Pedido $pedido): Pedido
    {
        return DB::transaction(function () use ($pedido) {
            $pedido = Pedido::with('cliente')->lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado !== 'confirmado' || $pedido->ruta_id) {
                throw new ReglaNegocioException('Solo puede asignarse a una ruta un pedido confirmado y sin ruta.');
            }

            $zona = $pedido->cliente->zona;

            // La ruta sale de la sede que despacha el pedido
            $ruta = RutaEntrega::with('vehiculo')
                ->where('estado', 'planificada')
                ->where('zona', $zona)
                ->where('almacen_id', $pedido->almacen_id)
                ->lockForUpdate()
                ->orderBy('id')
                ->first();

            $ruta ??= RutaEntrega::create([
                'numero_ruta'           => 'R-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
                'zona'                  => $zona,
                'almacen_id'            => $pedido->almacen_id,
                'ubicaciones_incluidas' => '',
            ]);

            $ruta->update([
                'ubicaciones_incluidas' => trim($ruta->ubicaciones_incluidas.PHP_EOL.($pedido->direccion_entrega ?: $pedido->cliente->direccion)),
                'pedidos_planificados'  => $ruta->pedidos_planificados + 1,
            ]);

            $pedido->update(['ruta_id' => $ruta->id]);

            return $pedido->load(['cliente', 'rutaEntrega']);
        });
    }

    public function iniciar(RutaEntrega $ruta): RutaEntrega
    {
        return DB::transaction(function () use ($ruta) {
            $ruta = RutaEntrega::with('vehiculo')->lockForUpdate()->findOrFail($ruta->id);

            if ($ruta->estado !== 'planificada') {
                throw new ReglaNegocioException('Solo puede iniciarse una ruta planificada.');
            }

            // Si no eligieron moto, el repartidor sale en la suya
            if (! $ruta->vehiculo_id && $ruta->empleado_id && ($moto = Vehiculo::where('empleado_id', $ruta->empleado_id)->first())) {
                $ruta->update(['vehiculo_id' => $moto->id]);
                $ruta->load('vehiculo');
            }

            // RN-10: moto, repartidor y horario definidos antes de procesar
            if (! $ruta->vehiculo_id || ! $ruta->empleado_id || ! $ruta->fecha_inicio) {
                throw new ReglaNegocioException('RN-10: la ruta requiere moto, repartidor y horario (fecha_inicio) antes de iniciarse.');
            }

            if ($ruta->pedidos()->doesntExist()) {
                throw new ReglaNegocioException('La ruta no tiene pedidos asignados.');
            }

            // La moto no carga toda la ruta de golpe: hace los viajes que indique carga()

            // RN-07: ni el vehículo ni el conductor pueden tener otra entrega activa
            $ocupada = RutaEntrega::where('estado', 'en_transito')
                ->where('id', '!=', $ruta->id)
                ->where(fn ($q) => $q->where('vehiculo_id', $ruta->vehiculo_id)
                    ->orWhere('empleado_id', $ruta->empleado_id))
                ->exists();

            if ($ocupada || $ruta->vehiculo->estado !== 'disponible') {
                throw new ReglaNegocioException('RN-07: la moto o el repartidor ya tienen una entrega activa (o la moto está en mantenimiento).');
            }

            $ruta->vehiculo->update(['estado' => 'en_ruta']);
            $ruta->update(['estado' => 'en_transito']);
            $ruta->pedidos()->where('estado', 'confirmado')->update(['estado' => 'en_ruta']);

            return $ruta->load(['vehiculo', 'empleado', 'pedidos']);
        });
    }

    public function completar(RutaEntrega $ruta): RutaEntrega
    {
        return DB::transaction(function () use ($ruta) {
            $ruta = RutaEntrega::with('vehiculo')->lockForUpdate()->findOrFail($ruta->id);

            if ($ruta->estado !== 'en_transito') {
                throw new ReglaNegocioException('Solo puede completarse una ruta en tránsito.');
            }

            if ($ruta->pedidos()->where('estado', '!=', 'entregado')->exists()) {
                throw new ReglaNegocioException('Quedan pedidos sin entregar en la ruta.');
            }

            $ruta->vehiculo->update(['estado' => 'disponible']);
            $ruta->update(['estado' => 'completada', 'fecha_fin' => now()]);

            return $ruta->load(['vehiculo', 'empleado']);
        });
    }

    /** El repartidor propone el orden de las paradas porque conoce las calles. */
    public function sugerir(RutaEntrega $ruta, string $texto, int $userId): RutaEntrega
    {
        if (! in_array($ruta->estado, ['planificada', 'en_transito'])) {
            throw new ReglaNegocioException('Solo se sugiere el recorrido de una ruta planificada o en tránsito.');
        }

        $ruta->update([
            'ruta_sugerida' => trim($texto),
            'sugerida_por'  => $userId,
            'sugerida_en'   => now(),
        ]);

        return $ruta;
    }
}
