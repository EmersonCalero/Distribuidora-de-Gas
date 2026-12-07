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

    // Nivel de llenos: agotado (0), bajo (1-50), medio (51-100), alto (más de 100)
    #[Url(as: 'nivel', except: '')]
    public $nivel = '';

    public function updating($propiedad)
    {
        if (in_array($propiedad, ['almacen_id', 'balon_id', 'nivel'])) {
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

        match ($this->nivel) {
            'agotado' => $consulta->where('stock_llenos', 0),
            'bajo' => $consulta->whereBetween('stock_llenos', [1, 50]),
            'medio' => $consulta->whereBetween('stock_llenos', [51, 100]),
            'alto' => $consulta->where('stock_llenos', '>', 100),
            default => null,
        };

        $consulta->orderBy('almacen_id')->orderBy('balon_id');

        $stocks = $consulta->paginate(10);

        return [
            'stocks' => $stocks,
            'almacenes' => Almacen::orderBy('nombre')->get(['id', 'nombre']),
            'balones' => Balon::orderBy('capacidad_kg')->orderBy('marca')->orderBy('tipo')->get(['id', 'codigo', 'marca', 'tipo', 'capacidad_kg']),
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
                <option value="{{ $b->id }}">{{ $b->descripcion() }} ({{ $b->codigo }})</option>
            @endforeach
        </select>
        <select wire:model.live="nivel" class="col-span-2 border rounded px-3 py-2 bg-white">
            <option value="">Todos los niveles de stock</option>
            <option value="agotado">Agotado (0 llenos)</option>
            <option value="bajo">Bajo (1 a 50)</option>
            <option value="medio">Medio (51 a 100)</option>
            <option value="alto">Alto (más de 100)</option>
        </select>
    </div>

    <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded">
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
                    <td class="p-2">{{ $s->balon->descripcion() }}<div class="text-xs text-gray-500">{{ $s->balon->codigo }}</div></td>
                    <td class="p-2">
                        @php
                            $n = $s->stock_llenos;
                            [$color, $texto] = match (true) {
                                $n == 0 => ['bg-red-100 text-red-700', 'Agotado'],
                                $n <= 50 => ['bg-orange-100 text-orange-700', 'Bajo'],
                                $n <= 100 => ['bg-yellow-100 text-yellow-800', 'Medio'],
                                default => ['bg-green-100 text-green-700', 'Alto'],
                            };
                        @endphp
                        <span class="font-semibold">{{ $n }}</span>
                        <span class="ml-1 rounded px-2 text-xs {{ $color }}">{{ $texto }}</span>
                    </td>
                    <td class="p-2 text-gray-700">{{ $s->stock_vacios }}</td>
                    <td class="p-2 text-orange-600">{{ $s->stock_mantenimiento }}</td>
                    <td class="p-2 text-red-600">{{ $s->stock_mal_estado }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-2 text-center">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table></div>

    {{ $stocks->links() }}
</div>
