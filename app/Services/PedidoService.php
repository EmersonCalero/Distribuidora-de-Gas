<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Almacen;
use App\Models\Balon;
use App\Models\Cliente;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

class PedidoService
{
    // Vale FISE: descuento fijo para un balón doméstico de hasta 10 kg
    public const DESCUENTO_FISE = 20.00;

    public function __construct(private StockService $stock)
    {
    }

    public function crear(array $d): Pedido
    {
        $cliente = $this->validarCliente($d['cliente_id']);
        $balon = Balon::findOrFail($d['balon_id']);

        if ($balon->estado !== 'activo') {
            throw new ReglaNegocioException('El balón solicitado está inactivo.');
        }

        return DB::transaction(function () use ($d, $cliente, $balon) {
            $venta = $this->datosVenta($d, $cliente, $balon, (int) $d['cantidad']);

            return Pedido::create([
                'cliente_id'      => $cliente->id,
                'empleado_id'     => $d['empleado_id'] ?? null,
                'registrado_por'  => $d['registrado_por'] ?? null,
                'balon_id'        => $balon->id,
                'cantidad'        => $d['cantidad'],
                'precio_unitario' => $balon->precio_venta,
                'estado'          => 'pendiente',
                'estado_pago'     => 'pendiente',
                'numero_comprobante' => $this->siguienteNumero($venta['tipo_comprobante']),
            ] + $venta)->load(['cliente', 'balon']);
        });
    }

    /** Modifica un pedido solo mientras esté pendiente; recalcula precio y total. */
    public function actualizar(Pedido $pedido, array $d): Pedido
    {
        return DB::transaction(function () use ($pedido, $d) {
            $pedido = Pedido::lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado !== 'pendiente') {
                throw new ReglaNegocioException('RN-09: solo puede modificarse un pedido pendiente.');
            }

            $balon = Balon::findOrFail($d['balon_id'] ?? $pedido->balon_id);
            $cantidad = (int) ($d['cantidad'] ?? $pedido->cantidad);

            // Si no llegan los datos de venta (por ejemplo desde la API), se conservan los del pedido
            $d += $pedido->only([
                'almacen_id', 'direccion_entrega', 'tipo_comprobante', 'ruc_factura', 'razon_social_factura',
                'usa_fise', 'codigo_vale_fise', 'dni_beneficiario_fise', 'comentario',
            ]);
            $venta = $this->datosVenta($d, $pedido->cliente, $balon, $cantidad);

            if ($venta['tipo_comprobante'] !== $pedido->tipo_comprobante) {
                $venta['numero_comprobante'] = $this->siguienteNumero($venta['tipo_comprobante']);
            }

            $pedido->update([
                'empleado_id'     => $pedido->empleado_id,
                'balon_id'        => $balon->id,
                'cantidad'        => $cantidad,
                'precio_unitario' => $balon->precio_venta,
            ] + $venta);

            return $pedido->load(['cliente', 'balon']);
        });
    }

    /** Confirma el pedido y descuenta el stock de balones llenos del almacén indicado. */
    public function confirmar(Pedido $pedido, int $almacenId, int $userId): Pedido
    {
        return DB::transaction(function () use ($pedido, $almacenId, $userId) {
            $pedido = Pedido::lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado !== 'pendiente') {
                throw new ReglaNegocioException('Solo puede confirmarse un pedido pendiente.');
            }

            $this->validarCliente($pedido->cliente_id); // RN-05

            $this->stock->mover([                        // RN-01, RN-02, RN-03
                'balon_id'     => $pedido->balon_id,
                'almacen_id'   => $almacenId,
                'user_id'      => $userId,
                'pedido_id'    => $pedido->id,
                'tipo'         => 'salida',
                'estado_balon' => 'lleno',
                'cantidad'     => $pedido->cantidad,
                'motivo'       => 'pedido',
            ]);

            $pedido->update(['estado' => 'confirmado']);

            return $pedido->load(['cliente', 'balon']);
        });
    }

    /** Cancela un pedido solo si sigue pendiente (todavía no descontó stock). */
    public function cancelar(Pedido $pedido): Pedido
    {
        return DB::transaction(function () use ($pedido) {
            $pedido = Pedido::lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado !== 'pendiente') {
                throw new ReglaNegocioException('RN-09: solo puede cancelarse un pedido pendiente.');
            }

            $pedido->update(['estado' => 'cancelado']);

            return $pedido->load(['cliente', 'balon']);
        });
    }

    /**
     * Comprobante (boleta por defecto, factura si el cliente la pide), vale FISE, dirección y total.
     */
    private function datosVenta(array $d, Cliente $cliente, Balon $balon, int $cantidad): array
    {
        $tipo = ($d['tipo_comprobante'] ?? 'boleta') === 'factura' ? 'factura' : 'boleta';
        $usaFise = (bool) ($d['usa_fise'] ?? false);

        if ($tipo === 'factura' && (blank($d['ruc_factura'] ?? null) || blank($d['razon_social_factura'] ?? null))) {
            throw new ReglaNegocioException('Para emitir factura se necesita el RUC y la razón social.');
        }

        if ($usaFise) {
            if ((float) $balon->capacidad_kg > 10) {
                throw new ReglaNegocioException('El vale FISE solo se aplica a balones de hasta 10 kg.');
            }
            if ($tipo === 'factura') {
                throw new ReglaNegocioException('El vale FISE es para uso doméstico: se emite con boleta, no con factura.');
            }
            if (blank($d['codigo_vale_fise'] ?? null) || blank($d['dni_beneficiario_fise'] ?? null)) {
                throw new ReglaNegocioException('Para usar el vale FISE se necesita el código del vale y el DNI del beneficiario.');
            }
        }

        $subtotal = round($cantidad * (float) $balon->precio_venta, 2);
        $descuento = $usaFise ? min(self::DESCUENTO_FISE, $subtotal) : 0;

        // Sede que despacha: la elegida, o la que atiende la zona del cliente (la más cercana)
        $sede = filled($d['almacen_id'] ?? null) ? (int) $d['almacen_id'] : Almacen::sedeParaZona($cliente->zona)?->id;

        return [
            'almacen_id'            => $sede,
            'direccion_entrega'     => filled($d['direccion_entrega'] ?? null) ? trim($d['direccion_entrega']) : $cliente->direccion,
            'tipo_comprobante'      => $tipo,
            'ruc_factura'           => $tipo === 'factura' ? $d['ruc_factura'] : null,
            'razon_social_factura'  => $tipo === 'factura' ? trim($d['razon_social_factura']) : null,
            'usa_fise'              => $usaFise,
            'codigo_vale_fise'      => $usaFise ? trim($d['codigo_vale_fise']) : null,
            'dni_beneficiario_fise' => $usaFise ? $d['dni_beneficiario_fise'] : null,
            'descuento'             => $descuento,
            'total'                 => round($subtotal - $descuento, 2),
            'comentario'            => filled($d['comentario'] ?? null) ? trim($d['comentario']) : null,
        ];
    }

    // Correlativo simulado: B001-000001 para boletas, F001-000001 para facturas
    private function siguienteNumero(string $tipo): string
    {
        $serie = $tipo === 'factura' ? 'F001' : 'B001';

        $ultimo = Pedido::where('numero_comprobante', 'like', $serie.'-%')
            ->lockForUpdate()
            ->max('numero_comprobante');

        $correlativo = $ultimo ? (int) substr($ultimo, 5) + 1 : 1;

        return $serie.'-'.str_pad((string) $correlativo, 6, '0', STR_PAD_LEFT);
    }

    private function validarCliente(int $clienteId): Cliente
    {
        $cliente = Cliente::with('usuario')->findOrFail($clienteId);
        $u = $cliente->usuario;

        $completo = $cliente->activo && $u
            && filled($u->nombre) && filled($u->telefono) && filled($cliente->direccion);

        if (! $completo) {
            throw new ReglaNegocioException('RN-05: el cliente está inactivo o tiene datos incompletos (nombre, teléfono o dirección).');
        }

        return $cliente;
    }
}
