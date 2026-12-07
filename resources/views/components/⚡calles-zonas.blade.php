<?php

use App\Models\Almacen;
use App\Models\Calle;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

/*
 * Calles de la ciudad y su zona. Con esta lista el sistema reconoce la zona (y la sede)
 * a partir de la dirección. Las calles nuevas se agregan solas cuando la recepcionista
 * elige la zona de una dirección que no conocía; aquí el administrador las corrige.
 */
new class extends Component
{
    public $nombre = '';
    public $zona = '';
    public $buscar = '';
    public $mensaje = '';

    public function agregar()
    {
        Gate::authorize('calles.agregar');

        $this->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('calles', 'nombre')],
            'zona' => ['required', 'string', 'max:100'],
        ], [
            'nombre.required' => 'Escribe el nombre de la calle (Ej.: Jr. Kiteni).',
            'nombre.unique' => 'Esa calle ya está registrada.',
            'zona.required' => 'Elige la zona.',
        ]);

        Calle::create(['nombre' => trim($this->nombre), 'zona' => $this->zona]);
        $this->reset(['nombre']);
        $this->mensaje = 'Calle agregada.';
    }

    public function cambiarZona(int $id, string $zona)
    {
        Gate::authorize('calles.agregar');

        Calle::findOrFail($id)->update(['zona' => $zona]);
        $this->mensaje = 'Zona de la calle actualizada.';
    }

    public function eliminar(int $id)
    {
        Gate::authorize('calles.eliminar');

        Calle::findOrFail($id)->delete();
        $this->mensaje = 'Calle eliminada.';
    }

    public function with(): array
    {
        $sedes = Almacen::orderBy('id')->get();

        return [
            'zonas' => $sedes->flatMap(fn ($a) => $a->listaZonas())->unique()->values(),
            'sedes' => $sedes,
            'calles' => Calle::when($this->buscar, fn ($q) => $q->where('nombre', 'like', '%' . $this->buscar . '%'))
                ->orderBy('zona')->orderBy('nombre')->get(),
        ];
    }
};
?>

<div class="mt-6 space-y-3 rounded-xl bg-white p-4 shadow">
    <h2 class="text-lg font-bold">Calles y zonas de la ciudad</h2>
    <p class="text-xs text-gray-600">
        La ciudad se divide en dos: la Zona 1 la atiende el Almacén N°1 y la Zona 2 el Almacén N°2. Con esta lista el sistema
        reconoce la zona al escribir una dirección. Si la calle es nueva, la busca en el mapa (OpenStreetMap) y la asigna
        al almacén más cercano; queda guardada aquí.
    </p>

    @if ($mensaje)
        <p class="rounded bg-green-100 px-3 py-2 text-sm text-green-700">{{ $mensaje }}</p>
    @endif

    @can('calles.agregar')
        <form wire:submit="agregar" class="grid grid-cols-1 gap-2 md:grid-cols-3">
            <div>
                <input type="text" wire:model="nombre" placeholder="Calle (Ej.: Jr. Kiteni)" class="w-full border rounded px-3 py-2">
                @error('nombre') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <select wire:model="zona" class="w-full border rounded px-3 py-2">
                    <option value="">Zona</option>
                    @foreach ($zonas as $z)
                        <option value="{{ $z }}">{{ $z }}</option>
                    @endforeach
                </select>
                @error('zona') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Agregar calle</button>
        </form>
    @endcan

    <input type="text" wire:model.live.debounce.400ms="buscar" placeholder="Buscar calle" class="w-full border rounded px-3 py-2">

    <div class="overflow-x-auto"><table class="w-full text-left text-sm">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Calle</th>
                <th class="p-2">Zona</th>
                <th class="p-2">Sede</th>
                <th class="p-2">Mapa</th>
                @can('calles.eliminar') <th class="p-2"></th> @endcan
            </tr>
        </thead>
        <tbody>
            @forelse ($calles as $c)
                <tr wire:key="calle-{{ $c->id }}" class="border-b">
                    <td class="p-2">{{ $c->nombre }}</td>
                    <td class="p-2">
                        @can('calles.agregar')
                            <select x-on:change="$wire.cambiarZona({{ $c->id }}, $event.target.value)" class="border rounded px-2 py-1">
                                @foreach ($zonas->merge([$c->zona])->unique() as $z)
                                    <option value="{{ $z }}" @selected($z === $c->zona)>{{ $z }}</option>
                                @endforeach
                            </select>
                        @else
                            {{ $c->zona }}
                        @endcan
                    </td>
                    <td class="p-2 text-xs text-sky-800">{{ \App\Models\Almacen::sedeParaZona($c->zona)?->nombreCorto() ?? 'Sin sede' }}</td>
                    <td class="p-2 text-xs">
                        @if ($c->latitud)
                            <a href="https://www.google.com/maps/search/?api=1&query={{ $c->latitud }},{{ $c->longitud }}" target="_blank" class="text-blue-700 underline">ver</a>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>
                    @can('calles.eliminar')
                        <td class="p-2">
                            <button type="button" wire:click="eliminar({{ $c->id }})" wire:confirm="¿Quitar la calle {{ $c->nombre }}?"
                                    class="rounded bg-red-600 px-2 py-1 text-xs text-white hover:bg-red-700">Quitar</button>
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="5" class="p-2 text-center text-gray-500">No hay calles registradas.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</div>
