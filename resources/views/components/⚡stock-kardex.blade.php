<?php

use App\Models\Almacen;
use App\Models\Balon;
use App\Models\MovimientoStock;
use App\Models\StockBalon;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public $balon_id = '';
    public $almacen_id = '';
    public $estado_balon = 'lleno';

    // Cuando se registra un movimiento, el kardex se vuelve a dibujar
    #[On('movimiento-registrado')]
    public function refrescar()
    {
    }

    public function with(): array
    {
        $filas = collect();
        $stockActual = null;

        if ($this->balon_id && $this->almacen_id) {
            $movimientos = MovimientoStock::with('user')
                ->where('balon_id', $this->balon_id)
                ->where('almacen_id', $this->almacen_id)
                ->where('estado_balon', $this->estado_balon)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            // Saldo acumulado: la entrada suma y la salida resta
            $saldo = 0;
            $filas = $movimientos->map(function ($m) use (&$saldo) {
                $saldo += $m->tipo === 'entrada' ? $m->cantidad : -$m->cantidad;
                return ['mov' => $m, 'saldo' => $saldo];
            });

            $campo = [
                'lleno' => 'stock_llenos',
                'vacio' => 'stock_vacios',
                'mantenimiento' => 'stock_mantenimiento',
                'mal_estado' => 'stock_mal_estado',
            ][$this->estado_balon];

            $stockActual = StockBalon::where('balon_id', $this->balon_id)
                ->where('almacen_id', $this->almacen_id)
                ->value($campo) ?? 0;
        }

        return [
            'filas' => $filas,
            'stockActual' => $stockActual,
            'balones' => Balon::orderBy('capacidad_kg')->orderBy('marca')->orderBy('tipo')->get(['id', 'codigo', 'marca', 'tipo', 'capacidad_kg']),
            'almacenes' => Almacen::orderBy('nombre')->get(['id', 'nombre']),
        ];
    }
};
?>

<div class="space-y-4">
    <h2 class="text-lg font-bold">Kardex de movimientos</h2>

    <div class="grid grid-cols-3 gap-2">
        <select wire:model.live="balon_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Elige un balón</option>
            @foreach ($balones as $b)
                <option value="{{ $b->id }}">{{ $b->descripcion() }} ({{ $b->codigo }})</option>
            @endforeach
        </select>
        <select wire:model.live="almacen_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Elige un almacén</option>
            @foreach ($almacenes as $a)
                <option value="{{ $a->id }}">{{ $a->nombre }}</option>
            @endforeach
        </select>
        <select wire:model.live="estado_balon" class="border rounded px-3 py-2 bg-white">
            <option value="lleno">Llenos</option>
            <option value="vacio">Vacíos</option>
            <option value="mantenimiento">En mantenimiento</option>
            <option value="mal_estado">En mal estado</option>
        </select>
    </div>

    @if ($stockActual !== null)
        <p class="text-sm">Stock actual: <strong>{{ $stockActual }}</strong>
            @if ($filas->isNotEmpty() && $filas->last()['saldo'] != $stockActual)
                <span class="text-amber-700">(el saldo del kardex es {{ $filas->last()['saldo'] }}: hay stock cargado sin movimiento)</span>
            @endif
        </p>

        <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded">
            <thead>
                <tr class="bg-gray-200">
                    <th class="p-2">Fecha</th>
                    <th class="p-2">Motivo</th>
                    <th class="p-2">Usuario</th>
                    <th class="p-2 text-right">Entrada</th>
                    <th class="p-2 text-right">Salida</th>
                    <th class="p-2 text-right">Saldo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($filas as $f)
                    <tr wire:key="kardex-{{ $f['mov']->id }}" class="border-b">
                        <td class="p-2">{{ $f['mov']->created_at->format('d/m/Y H:i') }}</td>
                        <td class="p-2">{{ $f['mov']->motivo }}</td>
                        <td class="p-2">{{ $f['mov']->user?->name }}</td>
                        <td class="p-2 text-right text-green-700">{{ $f['mov']->tipo === 'entrada' ? '+'.$f['mov']->cantidad : '' }}</td>
                        <td class="p-2 text-right text-red-700">{{ $f['mov']->tipo === 'salida' ? '-'.$f['mov']->cantidad : '' }}</td>
                        <td class="p-2 text-right font-medium">{{ $f['saldo'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-2 text-center">Sin movimientos.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    @else
        <p class="text-sm text-gray-600">Elige balón y almacén para ver el kardex.</p>
    @endif
</div>
