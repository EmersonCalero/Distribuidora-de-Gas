<?php

use App\Models\Entrega;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[On('entrega-guardada')]
    public function refrescar()
    {
    }

    public function with(): array
    {
        $user = auth()->user();

        $consulta = Entrega::with(['pedido.cliente.usuario', 'pedido.balon', 'pedido.pagos', 'rutaEntrega']);

        // El repartidor ve solo las entregas de sus rutas
        if ($user->rol === 'repartidor') {
            $consulta->whereHas('rutaEntrega', fn ($r) => $r->where('empleado_id', $user->empleado_id ?? 0));
        }

        return ['entregas' => $consulta->latest('id')->paginate(10)];
    }
};
?>

<div class="space-y-4">
    <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded text-sm">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Pedido</th>
                <th class="p-2">Cliente</th>
                <th class="p-2">Ruta</th>
                <th class="p-2">Entregados</th>
                <th class="p-2">Vacíos</th>
                <th class="p-2">Cobro</th>
                <th class="p-2">Fecha</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($entregas as $e)
                <tr wire:key="entrega-{{ $e->id }}" class="border-b align-top">
                    <td class="p-2">#{{ $e->pedido_id }}<div class="text-xs text-gray-500">{{ $e->pedido?->cantidad }} x {{ $e->pedido?->balon?->descripcion() }}</div></td>
                    <td class="p-2">
                        <span class="font-medium">{{ $e->pedido?->cliente?->nombreMostrar() }}</span>
                        @if ($e->observaciones)
                            <div class="text-xs italic text-gray-600">"{{ $e->observaciones }}"</div>
                        @endif
                    </td>
                    <td class="p-2">{{ $e->rutaEntrega?->numero_ruta }}</td>
                    <td class="p-2">{{ $e->balones_entregados }}</td>
                    <td class="p-2 {{ $e->balones_retornados < $e->balones_entregados ? 'font-semibold text-red-700' : '' }}">
                        {{ $e->balones_retornados }}
                        @if ($e->balones_retornados < $e->balones_entregados)
                            <div class="text-xs">faltan {{ $e->balones_entregados - $e->balones_retornados }}</div>
                        @endif
                    </td>
                    <td class="p-2">
                        @forelse ($e->pedido?->pagos ?? [] as $pg)
                            <div class="whitespace-nowrap">
                                S/ {{ number_format($pg->monto, 2) }} {{ $pg->metodo }}
                                <span class="text-xs text-gray-500">({{ str_replace('_', ' ', $pg->estado) }})</span>
                            </div>
                        @empty
                            <span class="text-xs text-red-700">sin cobro</span>
                        @endforelse
                    </td>
                    <td class="p-2">{{ $e->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-2 text-center">Sin entregas registradas.</td></tr>
            @endforelse
        </tbody>
    </table></div>

    {{ $entregas->links() }}
</div>
