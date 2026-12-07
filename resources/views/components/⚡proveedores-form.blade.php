<?php

use App\Models\Proveedor;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Proveedor $registro = null;   // null = crear; con registro = editar

    public $ruc = '';
    public $razon_social = '';
    public $telefono = '';
    public $direccion = '';

    protected function rules(): array
    {
        $id = $this->registro?->id;

        return [
            'ruc' => ['required', 'digits:11', Rule::unique('proveedores', 'ruc')->ignore($id)],
            'razon_social' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'digits:9', Rule::unique('proveedores', 'telefono')->ignore($id)],
            'direccion' => ['required', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'ruc.required' => 'El RUC es obligatorio.',
            'ruc.digits' => 'El RUC debe tener exactamente 11 dígitos.',
            'ruc.unique' => 'Ya existe un proveedor con ese RUC.',
            'razon_social.required' => 'La razón social es obligatoria.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.digits' => 'El teléfono debe tener 9 dígitos.',
            'telefono.unique' => 'Ese teléfono ya pertenece a otro proveedor.',
            'direccion.required' => 'La dirección es obligatoria.',
        ];
    }

    // Valida en tiempo real y recorta espacios de los textos
    public function updated($propiedad)
    {
        if (in_array($propiedad, ['razon_social', 'direccion'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }
        $this->validateOnly($propiedad);
    }

    public function guardar()
    {
        Gate::authorize($this->registro ? 'proveedores.editar' : 'proveedores.crear');

        $datos = $this->validate();

        if ($this->registro) {
            $this->registro->update($datos);
        } else {
            Proveedor::create($datos);
        }

        $this->cancelar();
        session()->flash('ok', 'Proveedor guardado correctamente.');
        $this->dispatch('proveedor-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    // Si se eliminó el registro que se estaba editando, se limpia el formulario
    #[On('proveedor-eliminado')]
    public function registroEliminado($id)
    {
        if ($this->registro?->id == $id) {
            $this->cancelar();
        }
    }

    // La tabla pide editar un registro
    #[On('editar-proveedor')]
    public function editar($id)
    {
        Gate::authorize('proveedores.editar');

        $this->registro = Proveedor::findOrFail($id);
        $this->fill([
            'ruc' => $this->registro->ruc,
            'razon_social' => $this->registro->razon_social,
            'telefono' => $this->registro->telefono,
            'direccion' => $this->registro->direccion,
        ]);
        $this->resetValidation();
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if ($registro ? auth()->user()->can('proveedores.editar') : auth()->user()->can('proveedores.crear'))
    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $registro ? 'Editar proveedor' : 'Nuevo proveedor' }}</h2>

        <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="ruc" class="block text-sm font-medium">RUC</label>
            <input id="ruc" type="text" maxlength="11" wire:model.blur="ruc" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('ruc') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="razon_social" class="block text-sm font-medium">Razón social</label>
            <input id="razon_social" type="text" wire:model.blur="razon_social" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('razon_social') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="telefono" class="block text-sm font-medium">Teléfono</label>
            <input id="telefono" type="text" maxlength="9" wire:model.blur="telefono" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('telefono') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="direccion" class="block text-sm font-medium">Dirección</label>
            <input id="direccion" type="text" wire:model.blur="direccion" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('direccion') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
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
