<?php

use App\Models\Almacen;
use App\Models\Balon;
use App\Models\StockBalon;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'almacen', except: '')]
    public $almacen_id = '';

    #[Url(as: 'balon', except: '')]
    public $balon_id = '';

    public function updating($propiedad)
    {
        if (in_array($propiedad, ['almacen_id', 'balon_id'])) {
            $this->resetPage();
        }
    }

    #[On('stock-actualizado')]
    public function refrescar()
    {
    }

    public function with(): array
    {
        $consulta = StockBalon::query()->with(['balon', 'almacen']);

        if ($this->almacen_id) {
            $consulta->where('almacen_id', $this->almacen_id);
        }
        if ($this->balon_id) {
            $consulta->where('balon_id', $this->balon_id);
        }

        return [
            'stocks' => $consulta->orderBy('almacen_id')->orderBy('balon_id')->paginate(10),
            'almacenes' => Almacen::orderBy('nombre')->get(['id', 'nombre']),
            'balones' => Balon::orderBy('codigo')->get(['id', 'codigo', 'marca']),
        ];
    }
};
?>

<div class="space-y-4">
    <div class="grid grid-cols-2 gap-2">
        <select wire:model.live="almacen_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos los almacenes</option>
            @foreach ($almacenes as $a)
                <option value="{{ $a->id }}">{{ $a->nombre }}</option>
            @endforeach
        </select>
        <select wire:model.live="balon_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos los balones</option>
            @foreach ($balones as $b)
                <option value="{{ $b->id }}">{{ $b->codigo }} - {{ $b->marca }}</option>
            @endforeach
        </select>
    </div>

    <table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Almacén</th>
                <th class="p-2">Balón</th>
                <th class="p-2">Llenos</th>
                <th class="p-2">Vacíos</th>
                <th class="p-2">Mantenim.</th>
                <th class="p-2">Mal estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stocks as $s)
                <tr wire:key="stock-{{ $s->id }}" class="border-b">
                    <td class="p-2">{{ $s->almacen->nombre }}</td>
                    <td class="p-2">{{ $s->balon->codigo }}</td>
                    <td class="p-2 font-semibold text-green-700">{{ $s->stock_llenos }}</td>
                    <td class="p-2 text-gray-700">{{ $s->stock_vacios }}</td>
                    <td class="p-2 text-orange-600">{{ $s->stock_mantenimiento }}</td>
                    <td class="p-2 text-red-600">{{ $s->stock_mal_estado }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-2 text-center">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $stocks->links() }}
</div>
