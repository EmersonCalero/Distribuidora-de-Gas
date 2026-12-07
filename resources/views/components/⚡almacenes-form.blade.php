<?php

use App\Models\Almacen;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Almacen $registro = null;   // null = crear; con registro = editar

    public $nombre = '';
    public $direccion = '';
    public $capacidad = '';
    public $zonas = '';         // zonas de la ciudad que atiende, separadas por comas
    public $latitud = '';       // ubicación del almacén (de Google Maps)
    public $longitud = '';

    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'direccion' => ['required', 'string', 'max:255'],
            'capacidad' => ['required', 'integer', 'min:1'],
            'zonas' => ['nullable', 'string', 'max:255'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    protected function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'direccion.required' => 'La dirección es obligatoria.',
            'capacidad.required' => 'La capacidad es obligatoria.',
            'capacidad.integer' => 'La capacidad debe ser un número entero.',
            'capacidad.min' => 'La capacidad debe ser al menos 1.',
            'zonas.max' => 'Las zonas admiten como máximo 255 caracteres.',
        ];
    }

    // Valida en tiempo real y recorta espacios de los textos
    public function updated($propiedad)
    {
        if (in_array($propiedad, ['nombre', 'direccion', 'zonas'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }
        $this->validateOnly($propiedad);
    }

    public function guardar()
    {
        Gate::authorize($this->registro ? 'almacenes.editar' : 'almacenes.crear');

        $datos = $this->validate();
        $datos['latitud'] = filled($datos['latitud']) ? $datos['latitud'] : null;
        $datos['longitud'] = filled($datos['longitud']) ? $datos['longitud'] : null;
        $datos['zonas'] = filled($datos['zonas']) ? implode(', ', array_filter(array_map('trim', explode(',', $datos['zonas'])))) : null;

        if ($this->registro) {
            $this->registro->update($datos);
        } else {
            Almacen::create($datos);
        }

        $this->cancelar();
        session()->flash('ok', 'Almacén guardado correctamente.');
        $this->dispatch('almacen-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    // Si se eliminó el registro que se estaba editando, se limpia el formulario
    #[On('almacen-eliminado')]
    public function registroEliminado($id)
    {
        if ($this->registro?->id == $id) {
            $this->cancelar();
        }
    }

    // La tabla pide editar un registro
    #[On('editar-almacen')]
    public function editar($id)
    {
        Gate::authorize('almacenes.editar');

        $this->registro = Almacen::findOrFail($id);
        $this->fill([
            'nombre' => $this->registro->nombre,
            'direccion' => $this->registro->direccion,
            'capacidad' => $this->registro->capacidad,
            'zonas' => $this->registro->zonas ?? '',
            'latitud' => $this->registro->latitud ?? '',
            'longitud' => $this->registro->longitud ?? '',
        ]);
        $this->resetValidation();
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if ($registro ? auth()->user()->can('almacenes.editar') : auth()->user()->can('almacenes.crear'))
    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $registro ? 'Editar almacén' : 'Nuevo almacén' }}</h2>

        <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="nombre" class="block text-sm font-medium">Nombre</label>
            <input id="nombre" type="text" wire:model.blur="nombre" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('nombre') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="direccion" class="block text-sm font-medium">Dirección</label>
            <input id="direccion" type="text" wire:model.blur="direccion" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('direccion') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="capacidad" class="block text-sm font-medium">Capacidad (balones)</label>
            <input id="capacidad" type="number" wire:model.blur="capacidad" class="w-full border rounded px-3 py-2">
            @error('capacidad') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="col-span-2">
            <label for="zonas" class="block text-sm font-medium">Zonas de la ciudad que atiende</label>
            <input id="zonas" type="text" wire:model.blur="zonas" placeholder="Ej.: Zona 1"
                   class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            <p class="text-xs text-gray-500">Separadas por comas. Los pedidos de clientes de estas zonas los despacha esta sede.</p>
            @error('zonas') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="latitud" class="block text-sm font-medium">Latitud</label>
            <input id="latitud" type="text" wire:model.blur="latitud" placeholder="-12.8585513" class="w-full border rounded px-3 py-2">
            @error('latitud') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="longitud" class="block text-sm font-medium">Longitud</label>
            <input id="longitud" type="text" wire:model.blur="longitud" placeholder="-72.6949548" class="w-full border rounded px-3 py-2">
            @error('longitud') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <p class="col-span-2 text-xs text-gray-500">La ubicación se copia de Google Maps (clic derecho sobre el almacén). Sirve para asignar cada calle nueva al almacén más cercano.</p>
        </div>


        <div class="flex gap-2">
            <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Guardar</button>
            <button type="button" wire:click="cancelar"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
    @else
        <p class="text-sm text-gray-500">No tienes permiso para registrar nuevos. Pulsa <strong>Editar</strong> en la lista para modificar uno.</p>
    @endif
</div>
