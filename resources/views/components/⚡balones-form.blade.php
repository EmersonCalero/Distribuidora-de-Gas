<?php

use App\Models\Balon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public ?Balon $registro = null;   // null = crear; con registro = editar

    public $codigo = '';
    public $marca = '';
    public $tipo = 'standard';
    public $capacidad_kg = '';
    public $precio_venta = '0';
    public $estado = 'activo';

    protected function rules(): array
    {
        $id = $this->registro?->id;

        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('balones', 'codigo')->ignore($id)],
            'marca' => ['required', 'string', 'max:100'],
            'tipo' => ['required', Rule::in(['standard', 'premium'])],
            'capacidad_kg' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            'precio_venta' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ];
    }

    protected function messages(): array
    {
        return [
            'codigo.required' => 'El código es obligatorio.',
            'codigo.unique' => 'Ya existe un balón con ese código.',
            'codigo.max' => 'El código admite como máximo 20 caracteres.',
            'marca.required' => 'La marca es obligatoria.',
            'tipo.in' => 'El tipo debe ser standard o premium.',
            'capacidad_kg.required' => 'La capacidad es obligatoria.',
            'capacidad_kg.numeric' => 'La capacidad debe ser un número.',
            'capacidad_kg.min' => 'La capacidad debe ser mayor que 0.',
            'capacidad_kg.max' => 'La capacidad no puede superar 999.99 kg.',
            'precio_venta.required' => 'El precio es obligatorio.',
            'precio_venta.numeric' => 'El precio debe ser un número.',
            'precio_venta.min' => 'El precio no puede ser negativo.',
            'estado.in' => 'El estado debe ser activo o inactivo.',
        ];
    }

    // Valida en tiempo real y recorta espacios de los textos
    public function updated($propiedad)
    {
        if (in_array($propiedad, ['codigo', 'marca'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }
        $this->validateOnly($propiedad);
    }

    public function guardar()
    {
        Gate::authorize($this->registro ? 'balones.editar' : 'balones.crear');

        $datos = $this->validate();

        if ($this->registro) {
            $this->registro->update($datos);
        } else {
            Balon::create($datos);
        }

        $this->cancelar();
        session()->flash('ok', 'Balón guardado correctamente.');
        $this->dispatch('balon-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    // Si se eliminó el registro que se estaba editando, se limpia el formulario
    #[On('balon-eliminado')]
    public function registroEliminado($id)
    {
        if ($this->registro?->id == $id) {
            $this->cancelar();
        }
    }

    // La tabla pide editar un registro
    #[On('editar-balon')]
    public function editar($id)
    {
        Gate::authorize('balones.editar');

        $this->registro = Balon::findOrFail($id);
        $this->fill([
            'codigo' => $this->registro->codigo,
            'marca' => $this->registro->marca,
            'tipo' => $this->registro->tipo,
            'capacidad_kg' => $this->registro->capacidad_kg,
            'precio_venta' => $this->registro->precio_venta,
            'estado' => $this->registro->estado,
        ]);
        $this->resetValidation();
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if ($registro ? auth()->user()->can('balones.editar') : auth()->user()->can('balones.crear'))
    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $registro ? 'Editar balón' : 'Nuevo balón' }}</h2>

        <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="codigo" class="block text-sm font-medium">Código</label>
            <input id="codigo" type="text" maxlength="20" wire:model.blur="codigo" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('codigo') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="marca" class="block text-sm font-medium">Marca</label>
            <input id="marca" type="text" wire:model.blur="marca" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('marca') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="tipo" class="block text-sm font-medium">Tipo</label>
            <select id="tipo" wire:model.live="tipo" class="w-full border rounded px-3 py-2">
                <option value="standard">Standard</option>
                <option value="premium">Premium</option>
            </select>
            @error('tipo') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="capacidad_kg" class="block text-sm font-medium">Capacidad (kg)</label>
            <input id="capacidad_kg" type="number" step="0.01" wire:model.blur="capacidad_kg" class="w-full border rounded px-3 py-2">
            @error('capacidad_kg') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="precio_venta" class="block text-sm font-medium">Precio de venta (S/)</label>
            <input id="precio_venta" type="number" step="0.01" wire:model.blur="precio_venta" class="w-full border rounded px-3 py-2">
            @error('precio_venta') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="estado" class="block text-sm font-medium">Estado</label>
            <select id="estado" wire:model.live="estado" class="w-full border rounded px-3 py-2">
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
            </select>
            @error('estado') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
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
