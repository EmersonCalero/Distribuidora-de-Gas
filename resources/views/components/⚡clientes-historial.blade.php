<?php

use App\Models\Cliente;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Cliente $cliente = null;

    #[On('ver-historial')]
    public function abrir($id)
    {
        Gate::authorize('clientes.historial');

        $this->cliente = Cliente::findOrFail($id);
    }

    public function cerrar()
    {
        $this->reset();
    }

    public function with(): array
    {
        if (! $this->cliente) {
            return ['pedidos' => collect(), 'resumen' => null];
        }

        $pedidos = $this->cliente->pedidos()->with(['balon'])->latest()->get();
        $validos = $pedidos->where('estado', '!=', 'cancelado');

        $fechas = $validos->pluck('created_at')->sort()->values();
        $promedio = null;

        if ($fechas->count() >= 2) {
            $promedio = (int) round(abs($fechas->first()->diffInDays($fechas->last())) / ($fechas->count() - 1));
        }

        $ultimo = $fechas->last();

        return [
            'pedidos' => $pedidos->take(10),
            'resumen' => [
                'pedidos' => $validos->count(),
                'balones' => (int) $validos->sum('cantidad'),
                'entregado' => $validos->where('estado', 'entregado')->sum('total'),
                'ultimo' => $ultimo,
                'promedio' => $promedio,
                'proxima' => ($ultimo && $promedio) ? $ultimo->copy()->addDays($promedio) : null,
            ],
        ];
    }
};
?>

<div>
    @if ($cliente)
        <div class="mb-4 md:ml-4 space-y-3 rounded-xl bg-white p-5 shadow">
            <div class="flex items-start justify-between">
                <h2 class="text-lg font-bold">
                    Historial de {{ $cliente->nombreMostrar() }}
                </h2>
                <button type="button" wire:click="cerrar" class="text-sm text-gray-500 hover:text-gray-800">Cerrar</button>
            </div>

            <p class="text-sm">
                <span class="capitalize">{{ $cliente->tipo_cliente }}</span> - {{ $cliente->zona }}
                @if ($cliente->es_frecuente)
                    <span class="ml-1 rounded bg-yellow-200 px-2 text-xs">Frecuente</span>
                @endif
                @if ($cliente->dia_compra_habitual)
                    <br>Suele comprar el día: {{ $cliente->dia_compra_habitual }}
                @endif
            </p>

            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded bg-gray-100 p-2">
                    <div class="text-xl font-bold">{{ $resumen['pedidos'] }}</div>
                    <div class="text-xs text-gray-600">Pedidos</div>
                </div>
                <div class="rounded bg-gray-100 p-2">
                    <div class="text-xl font-bold">{{ $resumen['balones'] }}</div>
                    <div class="text-xs text-gray-600">Balones</div>
                </div>
                <div class="rounded bg-gray-100 p-2">
                    <div class="text-xl font-bold">S/ {{ number_format($resumen['entregado'], 2) }}</div>
                    <div class="text-xs text-gray-600">Entregado</div>
                </div>
            </div>

            @if ($resumen['ultimo'])
                <p class="text-sm">
                    Último pedido: {{ $resumen['ultimo']->format('d/m/Y') }}.
                    @if ($resumen['promedio'])
                        Compra cada {{ $resumen['promedio'] }} días en promedio;
                        próxima compra estimada: {{ $resumen['proxima']->format('d/m/Y') }}.
                    @endif
                </p>
            @endif

            @if (! $cliente->es_frecuente && $resumen['pedidos'] >= 3)
                <p class="rounded bg-amber-100 px-3 py-2 text-xs text-amber-800">
                    Ya tiene {{ $resumen['pedidos'] }} pedidos: considera marcarlo como cliente frecuente.
                </p>
            @endif

            <div class="overflow-x-auto"><table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="p-2">Fecha</th>
                        <th class="p-2">Pedido</th>
                        <th class="p-2">Total</th>
                        <th class="p-2">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pedidos as $p)
                        <tr wire:key="historial-{{ $p->id }}" class="border-b">
                            <td class="p-2">{{ $p->created_at->format('d/m/Y') }}</td>
                            <td class="p-2">{{ $p->cantidad }} x {{ $p->balon->descripcion() }}</td>
                            <td class="p-2">S/ {{ number_format($p->total, 2) }}</td>
                            <td class="p-2">{{ str_replace('_', ' ', $p->estado) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-2 text-center">Este cliente todavía no tiene pedidos.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
    @endif
</div>
