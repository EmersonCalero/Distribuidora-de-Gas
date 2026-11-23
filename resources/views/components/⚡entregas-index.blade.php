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
        return [
            'entregas' => Entrega::with(['pedido.cliente.usuario', 'pedido.balon', 'rutaEntrega'])
                ->latest('id')->paginate(10),
        ];
    }
};
?>

<div class="space-y-4">
    <table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Pedido</th>
                <th class="p-2">Cliente</th>
                <th class="p-2">Ruta</th>
                <th class="p-2">Entregados</th>
                <th class="p-2">Vacíos devueltos</th>
                <th class="p-2">Fecha</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($entregas as $e)
                <tr wire:key="entrega-{{ $e->id }}" class="border-b">
                    <td class="p-2">#{{ $e->pedido_id }}</td>
                    <td class="p-2">{{ $e->pedido?->cliente?->usuario?->apellido }}, {{ $e->pedido?->cliente?->usuario?->nombre }}</td>
                    <td class="p-2">{{ $e->rutaEntrega?->numero_ruta }}</td>
                    <td class="p-2">{{ $e->balones_entregados }}</td>
                    <td class="p-2">{{ $e->balones_retornados }}</td>
                    <td class="p-2 text-sm">{{ $e->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-2 text-center">Sin entregas registradas.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $entregas->links() }}
</div>
