@php
    // Los precios de los balones ya incluyen el IGV (18 %)
    $total = (float) $pedido->total;
    $gravada = round($total / 1.18, 2);
    $igv = round($total - $gravada, 2);
    $pagado = $pedido->pagado();
    $cliente = $pedido->cliente->usuario;
    $esFactura = $pedido->tipo_comprobante === 'factura';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $esFactura ? 'Factura' : 'Boleta' }} {{ $pedido->numero_comprobante }}</title>
    @vite('resources/css/app.css')
    <style>@media print { .no-print { display: none; } body { background: #fff; } }</style>
</head>
<body class="bg-gray-100">
    <div class="mx-auto my-6 max-w-xl rounded bg-white p-6 shadow text-sm">
        <div class="flex justify-between border-b pb-3">
            <div>
                <div class="text-lg font-bold">Distribuidora de Gas</div>
                <div>Quillabamba, La Convención - Cusco</div>
            </div>
            <div class="rounded border-2 border-gray-800 px-3 py-2 text-center">
                <div class="font-bold">{{ $esFactura ? 'FACTURA' : 'BOLETA DE VENTA' }}</div>
                <div class="font-bold">ELECTRÓNICA</div>
                <div>{{ $pedido->numero_comprobante }}</div>
            </div>
        </div>

        <div class="mt-3 space-y-1">
            <div><strong>Fecha:</strong> {{ $pedido->created_at->format('d/m/Y H:i') }}</div>
            @if ($esFactura)
                <div><strong>RUC:</strong> {{ $pedido->ruc_factura }}</div>
                <div><strong>Razón social:</strong> {{ $pedido->razon_social_factura }}</div>
            @else
                <div><strong>Cliente:</strong> {{ $pedido->cliente->nombreMostrar() }}</div>
                @if ($pedido->cliente->nombre_comercial)
                    <div><strong>Encargado:</strong> {{ $pedido->cliente->contacto() }}</div>
                @endif
                @if ($cliente->dni)
                    <div><strong>DNI:</strong> {{ $cliente->dni }}</div>
                @endif
            @endif
            <div><strong>Dirección:</strong> {{ $pedido->direccion_entrega ?: $pedido->cliente->direccion }}</div>
        </div>

        <table class="mt-4 w-full text-left">
            <thead>
                <tr class="border-b border-t">
                    <th class="py-1">Cant.</th>
                    <th class="py-1">Descripción</th>
                    <th class="py-1 text-right">P. unit.</th>
                    <th class="py-1 text-right">Importe</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="py-1">{{ $pedido->cantidad }}</td>
                    <td class="py-1">Balón de gas GLP {{ $pedido->balon->descripcion() }}</td>
                    <td class="py-1 text-right">{{ number_format($pedido->precio_unitario, 2) }}</td>
                    <td class="py-1 text-right">{{ number_format($pedido->cantidad * $pedido->precio_unitario, 2) }}</td>
                </tr>
                @if ($pedido->descuento > 0)
                    <tr>
                        <td></td>
                        <td class="py-1">Descuento vale FISE {{ $pedido->codigo_vale_fise }} (DNI {{ $pedido->dni_beneficiario_fise }})</td>
                        <td></td>
                        <td class="py-1 text-right">-{{ number_format($pedido->descuento, 2) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="mt-3 ml-auto w-56 space-y-1 border-t pt-2">
            <div class="flex justify-between"><span>Op. gravada</span><span>S/ {{ number_format($gravada, 2) }}</span></div>
            <div class="flex justify-between"><span>IGV 18 %</span><span>S/ {{ number_format($igv, 2) }}</span></div>
            <div class="flex justify-between font-bold"><span>Total</span><span>S/ {{ number_format($total, 2) }}</span></div>
            <div class="flex justify-between text-gray-600"><span>Pagado</span><span>S/ {{ number_format($pagado, 2) }}</span></div>
            @if ($total - $pagado > 0)
                <div class="flex justify-between font-semibold text-red-700"><span>Saldo</span><span>S/ {{ number_format($total - $pagado, 2) }}</span></div>
            @endif
        </div>

        <p class="mt-6 border-t pt-2 text-center text-xs text-gray-500">
            Representación simulada para el proyecto académico: no tiene validez ante SUNAT.
        </p>

        <div class="no-print mt-4 text-center">
            <button type="button" onclick="window.print()" class="rounded bg-blue-600 px-4 py-2 text-white">Imprimir</button>
        </div>
    </div>
</body>
</html>
