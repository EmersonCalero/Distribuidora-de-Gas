<?php

use App\Models\Almacen;
use App\Models\Empleado;
use App\Models\Vehiculo;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

// Motos lineales de reparto: cada una es de una sede y la maneja un repartidor
new class extends Component
{
    public ?Vehiculo $registro = null;   // null = crear; con registro = editar

    public $placa = '';
    public $marca = 'Wanxin';
    public $modelo = '';
    public $capacidad_balones = 2;
    public $almacen_id = '';
    public $empleado_id = '';
    public $estado = 'disponible';

    protected function rules(): array
    {
        $id = $this->registro?->id;

        return [
            'placa' => ['required', 'string', 'max:10', 'regex:' . Vehiculo::FORMATO_PLACA, Rule::unique('vehiculos', 'placa')->ignore($id)],
            'marca' => ['required', 'string', 'max:100'],
            'modelo' => ['required', 'string', 'max:100'],
            'capacidad_balones' => ['required', 'integer', 'min:1', 'max:4'],
            'almacen_id' => ['required', 'exists:almacenes,id'],
            'empleado_id' => ['nullable', Rule::exists('empleados', 'id')->where('activo', true), Rule::unique('vehiculos', 'empleado_id')->ignore($id)],
            'estado' => ['required', Rule::in(['disponible', 'en_ruta', 'mantenimiento'])],
        ];
    }

    protected function messages(): array
    {
        return [
            'placa.required' => 'La placa es obligatoria.',
            'placa.regex' => 'Placa de moto no válida. Ej.: 4521-1X, AB-1234 o ABC-1234.',
            'placa.unique' => 'Ya existe una moto con esa placa.',
            'placa.max' => 'La placa admite como máximo 10 caracteres.',
            'marca.required' => 'La marca es obligatoria.',
            'modelo.required' => 'El modelo es obligatorio.',
            'capacidad_balones.required' => 'Indica cuántos balones de 10 kg lleva por viaje.',
            'capacidad_balones.integer' => 'Debe ser un número entero.',
            'capacidad_balones.min' => 'Debe llevar al menos 1 balón por viaje.',
            'capacidad_balones.max' => 'Una moto lineal lleva como máximo 4 balones de 10 kg por viaje.',
            'almacen_id.required' => 'Elige la sede de la moto.',
            'almacen_id.exists' => 'La sede indicada no existe.',
            'empleado_id.exists' => 'El repartidor indicado no existe o está inactivo.',
            'empleado_id.unique' => 'Ese repartidor ya tiene otra moto asignada.',
            'estado.in' => 'El estado no es válido.',
        ];
    }

    public function updated($propiedad)
    {
        if (in_array($propiedad, ['placa', 'marca', 'modelo'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }
        if ($propiedad === 'placa') {
            $this->placa = Vehiculo::normalizarPlaca($this->placa);
        }
        // Al cambiar de sede, el repartidor debe ser de esa sede
        if ($propiedad === 'almacen_id' && $this->empleado_id
            && Empleado::whereKey($this->empleado_id)->value('almacen_id') != $this->almacen_id) {
            $this->empleado_id = '';
        }
        // Al elegir repartidor, la moto queda en su sede
        if ($propiedad === 'empleado_id' && $this->empleado_id) {
            $this->almacen_id = Empleado::whereKey($this->empleado_id)->value('almacen_id') ?? $this->almacen_id;
        }
        $this->validateOnly($propiedad);
    }

    public function guardar()
    {
        Gate::authorize($this->registro ? 'motos.editar' : 'motos.crear');

        $this->placa = Vehiculo::normalizarPlaca($this->placa);
        $datos = $this->validate();
        $datos['empleado_id'] = $datos['empleado_id'] ?: null;

        if ($this->registro) {
            $this->registro->update($datos);
        } else {
            Vehiculo::create($datos);
        }

        $this->cancelar();
        session()->flash('ok', 'Moto guardada correctamente.');
        $this->dispatch('vehiculo-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    #[On('vehiculo-eliminado')]
    public function registroEliminado($id)
    {
        if ($this->registro?->id == $id) {
            $this->cancelar();
        }
    }

    #[On('editar-vehiculo')]
    public function editar($id)
    {
        Gate::authorize('motos.editar');

        $this->registro = Vehiculo::findOrFail($id);
        $this->fill([
            'placa' => $this->registro->placa,
            'marca' => $this->registro->marca,
            'modelo' => $this->registro->modelo,
            'capacidad_balones' => $this->registro->capacidad_balones,
            'almacen_id' => $this->registro->almacen_id ?? '',
            'empleado_id' => $this->registro->empleado_id ?? '',
            'estado' => $this->registro->estado,
        ]);
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'sedes' => Almacen::orderBy('id')->get(),
            'repartidores' => Empleado::with('usuario')->where('activo', true)
                ->where('cargo', 'like', '%repartidor%')
                ->when($this->almacen_id, fn ($q, $sede) => $q->where('almacen_id', $sede))
                ->get(),
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if ($registro ? auth()->user()->can('motos.editar') : auth()->user()->can('motos.crear'))
    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $registro ? 'Editar moto' : 'Nueva moto lineal' }}</h2>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="placa" class="block text-sm font-medium">Placa</label>
                <input id="placa" type="text" maxlength="10" wire:model.blur="placa" placeholder="4521-1X" class="w-full border rounded px-3 py-2 uppercase">
                @error('placa') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="marca" class="block text-sm font-medium">Marca</label>
                <input id="marca" type="text" list="marcas-moto" wire:model.blur="marca" class="w-full border rounded px-3 py-2">
                <datalist id="marcas-moto">
                    <option value="Wanxin"><option value="Honda"><option value="Bajaj"><option value="Ronco"><option value="Lifan">
                </datalist>
                @error('marca') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="modelo" class="block text-sm font-medium">Modelo</label>
                <input id="modelo" type="text" wire:model.blur="modelo" placeholder="WX-150 A" class="w-full border rounded px-3 py-2">
                @error('modelo') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="capacidad_balones" class="block text-sm font-medium">Balones de 10 kg por viaje</label>
                <input id="capacidad_balones" type="number" min="1" max="4" wire:model.blur="capacidad_balones" class="w-full border rounded px-3 py-2">
                @error('capacidad_balones') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="almacen_id" class="block text-sm font-medium">Sede</label>
                <select id="almacen_id" wire:model.live="almacen_id" class="w-full border rounded px-3 py-2">
                    <option value="">Elegir...</option>
                    @foreach ($sedes as $s)
                        <option value="{{ $s->id }}">{{ $s->nombreCorto() }}</option>
                    @endforeach
                </select>
                @error('almacen_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="empleado_id" class="block text-sm font-medium">Repartidor a cargo</label>
                <select id="empleado_id" wire:model.live="empleado_id" class="w-full border rounded px-3 py-2">
                    <option value="">Sin asignar (de reserva)</option>
                    @foreach ($repartidores as $e)
                        <option value="{{ $e->id }}">{{ $e->usuario->nombre }} {{ $e->usuario->apellido }}</option>
                    @endforeach
                </select>
                @error('empleado_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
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

        <p class="text-xs text-gray-500">Una moto lineal lleva por viaje los balones de 10 kg indicados (normalmente 2, uno a cada lado) o un solo balón de 45 kg. Si la ruta tiene más, el repartidor hace varios viajes.</p>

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
