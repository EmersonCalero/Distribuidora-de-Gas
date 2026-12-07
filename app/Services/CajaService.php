<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

class CajaService
{
    /**
     * Registra un cobro de un pedido. Admite pagos parciales (a cuenta) hasta completar el total.
     * $d: monto, metodo, user_id y opcionalmente captura, observacion, estado (verificado|por_verificar).
     */
    public function registrarPago(Pedido $pedido, array $d): Pago
    {
        return DB::transaction(function () use ($pedido, $d) {
            $pedido = Pedido::lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado === 'cancelado') {
                throw new ReglaNegocioException('No se cobra un pedido cancelado.');
            }

            $monto = round((float) $d['monto'], 2);

            if ($monto <= 0) {
                throw new ReglaNegocioException('El monto cobrado debe ser mayor que cero.');
            }

            // Lo verificado más lo reportado y pendiente de verificar no puede pasar el total
            $comprometido = $pedido->pagado() + $pedido->porVerificar();
            $disponible = round((float) $pedido->total - $comprometido, 2);

            if ($monto > $disponible) {
                throw new ReglaNegocioException('El monto supera el saldo del pedido (S/ '.number_format(max($disponible, 0), 2).').');
            }

            $pago = Pago::create([
                'pedido_id'      => $pedido->id,
                'user_id'        => $d['user_id'],
                'monto'          => $monto,
                'metodo'         => $d['metodo'],
                'captura'        => $d['captura'] ?? null,
                'estado'         => $d['estado'] ?? 'verificado',
                'verificado_por' => ($d['estado'] ?? 'verificado') === 'verificado' ? $d['user_id'] : null,
                'observacion'    => filled($d['observacion'] ?? null) ? trim($d['observacion']) : null,
            ]);

            $this->recalcular($pedido);

            return $pago;
        });
    }

    /** La recepcionista revisa la captura o el efectivo que trajo el repartidor y lo confirma. */
    public function verificar(Pago $pago, int $userId): Pago
    {
        return $this->cambiarEstado($pago, 'verificado', $userId);
    }

    /** El cobro reportado no llegó (Yape no visto, monto distinto...): no cuenta para el saldo. */
    public function rechazar(Pago $pago, int $userId, ?string $motivo = null): Pago
    {
        return $this->cambiarEstado($pago, 'rechazado', $userId, $motivo);
    }

    /** Anota la fecha en que el cliente prometió pagar el saldo y un comentario de caja. */
    public function anotarCompromiso(Pedido $pedido, ?string $fecha, ?string $comentario): Pedido
    {
        $pedido->update([
            'fecha_compromiso_pago' => $fecha ?: null,
            'comentario'            => filled($comentario) ? trim($comentario) : null,
        ]);

        return $pedido;
    }

    private function cambiarEstado(Pago $pago, string $estado, int $userId, ?string $motivo = null): Pago
    {
        return DB::transaction(function () use ($pago, $estado, $userId, $motivo) {
            $pago = Pago::lockForUpdate()->findOrFail($pago->id);

            if ($pago->estado !== 'por_verificar') {
                throw new ReglaNegocioException('Este cobro ya fue revisado.');
            }

            $observacion = $pago->observacion;
            if ($estado === 'rechazado' && filled($motivo)) {
                $observacion = trim(($observacion ? $observacion.' | ' : '').'Rechazado: '.$motivo);
            }

            $pago->update([
                'estado'         => $estado,
                'verificado_por' => $userId,
                'observacion'    => $observacion ? mb_substr($observacion, 0, 255) : null,
            ]);

            $this->recalcular($pago->pedido);

            return $pago;
        });
    }

    /** Estado de pago según lo verificado: pendiente, parcial o pagado. */
    public function recalcular(Pedido $pedido): void
    {
        $pagado = $pedido->pagado();

        $estado = match (true) {
            $pagado >= (float) $pedido->total => 'pagado',
            $pagado > 0 => 'parcial',
            default => 'pendiente',
        };

        $cambios = ['estado_pago' => $estado];
        if ($estado === 'pagado') {
            $cambios['fecha_compromiso_pago'] = null;
        }

        $pedido->update($cambios);
    }
}
