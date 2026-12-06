<?php

use App\Models\Vehiculo;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Vehiculo $registro = null;   // null = crear; con registro = editar

    public $placa = '';
    public $marca = '';
    public $modelo = '';
    public $capacidad_balones = '';
    public $estado = 'disponible';

    protected function rules(): array
    {
        $id = $this->registro?->id;

        return [
            'placa' => ['required', 'string', 'max:10', Rule::unique('vehiculos', 'placa')->ignore($id)],
            'marca' => ['required', 'string', 'max:100'],
            'modelo' => ['required', 'string', 'max:100'],
            'capacidad_balones' => ['required', 'integer', 'min:1'],
            'estado' => ['required', Rule::in(['disponible', 'en_ruta', 'mantenimiento'])],
        ];
    }

    protected function messages(): array
    {
        return [
            'placa.required' => 'La placa es obligatoria.',
            'placa.unique' => 'Ya existe un vehículo con esa placa.',
            'placa.max' => 'La placa admite como máximo 10 caracteres.',
            'marca.required' => 'La marca es obligatoria.',
            'modelo.required' => 'El modelo es obligatorio.',
            'capacidad_balones.required' => 'La capacidad es obligatoria.',
            'capacidad_balones.integer' => 'La capacidad debe ser un número entero.',
            'capacidad_balones.min' => 'La capacidad debe ser al menos 1.',
            'estado.in' => 'El estado no es válido.',
        ];
    }

    // Valida en tiempo real y recorta espacios de los textos
    public function updated($propiedad)
    {
        if (in_array($propiedad, ['placa', 'marca', 'modelo'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }
        $this->validateOnly($propiedad);
    }

    public function guardar()
    {
        Gate::authorize('gestionar-vehiculos');

        $datos = $this->validate();

        if ($this->registro) {
            $this->registro->update($datos);
        } else {
            Vehiculo::create($datos);
        }

        $this->cancelar();
        session()->flash('ok', 'Vehículo guardado correctamente.');
        $this->dispatch('vehiculo-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    // Si se eliminó el registro que se estaba editando, se limpia el formulario
    #[On('vehiculo-eliminado')]
    public function registroEliminado($id)
    {
        if ($this->registro?->id == $id) {
            $this->cancelar();
        }
    }

    // La tabla pide editar un registro
    #[On('editar-vehiculo')]
    public function editar($id)
    {
        Gate::authorize('gestionar-vehiculos');

        $this->registro = Vehiculo::findOrFail($id);
        $this->fill([
            'placa' => $this->registro->placa,
            'marca' => $this->registro->marca,
            'modelo' => $this->registro->modelo,
            'capacidad_balones' => $this->registro->capacidad_balones,
            'estado' => $this->registro->estado,
        ]);
        $this->resetValidation();
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $registro ? 'Editar vehículo' : 'Nuevo vehículo' }}</h2>

        <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="placa" class="block text-sm font-medium">Placa</label>
            <input id="placa" type="text" maxlength="10" wire:model.blur="placa" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('placa') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="marca" class="block text-sm font-medium">Marca</label>
            <input id="marca" type="text" wire:model.blur="marca" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('marca') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="modelo" class="block text-sm font-medium">Modelo</label>
            <input id="modelo" type="text" wire:model.blur="modelo" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('modelo') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="capacidad_balones" class="block text-sm font-medium">Capacidad (balones)</label>
            <input id="capacidad_balones" type="number" wire:model.blur="capacidad_balones" class="w-full border rounded px-3 py-2">
            @error('capacidad_balones') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="estado" class="block text-sm font-medium">Estado</label>
            <select id="estado" wire:model.live="estado" class="w-full border rounded px-3 py-2">
                <option value="disponible">Disponible</option>
                <option value="en_ruta">En ruta</option>
                <option value="mantenimiento">Mantenimiento</option>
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
</div>
