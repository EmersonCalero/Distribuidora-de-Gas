<?php

use App\Models\Compra;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[On('compra-guardada')]
    public function refrescar()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'compras' => Compra::query()->with(['proveedor', 'balon', 'almacen'])->latest('id')->paginate(10),
        ];
    }
};
?>

<div class="space-y-4">
    <table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Fecha</th>
                <th class="p-2">Proveedor</th>
                <th class="p-2">Balón</th>
                <th class="p-2">Almacén</th>
                <th class="p-2">Cantidad</th>
                <th class="p-2">Precio</th>
                <th class="p-2">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($compras as $c)
                <tr wire:key="compra-{{ $c->id }}" class="border-b">
                    <td class="p-2">{{ $c->created_at->format('d/m/Y') }}</td>
                    <td class="p-2">{{ $c->proveedor->razon_social }}</td>
                    <td class="p-2">{{ $c->balon->codigo }}</td>
                    <td class="p-2">{{ $c->almacen->nombre }}</td>
                    <td class="p-2">{{ $c->cantidad }}</td>
                    <td class="p-2">S/ {{ number_format($c->precio_unitario, 2) }}</td>
                    <td class="p-2">S/ {{ number_format($c->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-2 text-center">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $compras->links() }}
</div>
