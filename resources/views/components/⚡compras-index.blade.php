<?php

use App\Models\Almacen;
use App\Models\Balon;
use App\Models\Compra;
use App\Models\Proveedor;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'proveedor', except: '')]
    public $proveedor_id = '';

    #[Url(as: 'almacen', except: '')]
    public $almacen_id = '';

    #[Url(as: 'balon', except: '')]
    public $balon_id = '';

    public function updating($propiedad)
    {
        if (in_array($propiedad, ['proveedor_id', 'almacen_id', 'balon_id'])) {
            $this->resetPage();
        }
    }

    #[On('compra-guardada')]
    public function refrescar()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $consulta = Compra::query()->with(['proveedor', 'balon', 'almacen']);

        if ($this->proveedor_id) {
            $consulta->where('proveedor_id', $this->proveedor_id);
        }
        if ($this->almacen_id) {
            $consulta->where('almacen_id', $this->almacen_id);
        }
        if ($this->balon_id) {
            $consulta->where('balon_id', $this->balon_id);
        }

        return [
            'compras' => $consulta->latest('id')->paginate(10),
            'proveedores' => Proveedor::orderBy('razon_social')->get(['id', 'razon_social']),
            'almacenes' => Almacen::orderBy('nombre')->get(['id', 'nombre']),
            'balones' => Balon::orderBy('codigo')->get(['id', 'codigo']),
        ];
    }
};
?>

<div class="space-y-4">
    <div class="grid grid-cols-3 gap-2">
        <select wire:model.live="proveedor_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos los proveedores</option>
            @foreach ($proveedores as $p)
                <option value="{{ $p->id }}">{{ $p->razon_social }}</option>
            @endforeach
        </select>
        <select wire:model.live="almacen_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos los almacenes</option>
            @foreach ($almacenes as $a)
                <option value="{{ $a->id }}">{{ $a->nombre }}</option>
            @endforeach
        </select>
        <select wire:model.live="balon_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos los balones</option>
            @foreach ($balones as $b)
                <option value="{{ $b->id }}">{{ $b->codigo }}</option>
            @endforeach
        </select>
    </div>

    <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded">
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
                    <td class="p-2">{{ $c->balon->descripcion() }}<div class="text-xs text-gray-500">{{ $c->balon->codigo }}</div></td>
                    <td class="p-2">{{ $c->almacen->nombre }}</td>
                    <td class="p-2">{{ $c->cantidad }}</td>
                    <td class="p-2">S/ {{ number_format($c->precio_unitario, 2) }}</td>
                    <td class="p-2">S/ {{ number_format($c->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-2 text-center">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table></div>

    {{ $compras->links() }}
</div>
