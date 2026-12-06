<?php

use App\Models\Empleado;
use App\Models\RutaEntrega;
use App\Models\Vehiculo;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?RutaEntrega $ruta = null;
    public $vehiculo_id = '';
    public $empleado_id = '';
    public $fecha_inicio = '';

    protected function rules(): array
    {
        return [
            'vehiculo_id' => ['nullable', 'exists:vehiculos,id'],
            'empleado_id' => ['nullable', Rule::exists('empleados', 'id')->where('activo', true)],
            'fecha_inicio' => ['nullable', 'date'],
        ];
    }

    protected function messages(): array
    {
        return [
            'vehiculo_id.exists' => 'El vehículo indicado no existe.',
            'empleado_id.exists' => 'El conductor indicado no existe o está inactivo.',
            'fecha_inicio.date' => 'La fecha y hora de inicio no son válidas.',
        ];
    }

    public function updated($propiedad)
    {
        $this->validateOnly($propiedad);
    }

    #[On('editar-ruta')]
    public function editar($id)
    {
        Gate::authorize('gestionar-rutas');

        $this->ruta = RutaEntrega::findOrFail($id);
        $this->fill([
            'vehiculo_id' => $this->ruta->vehiculo_id ?? '',
            'empleado_id' => $this->ruta->empleado_id ?? '',
            'fecha_inicio' => $this->ruta->fecha_inicio?->format('Y-m-d\TH:i') ?? '',
        ]);
        $this->resetValidation();
    }

    public function guardar()
    {
        Gate::authorize('gestionar-rutas');

        $datos = $this->validate();

        if ($this->ruta->estado !== 'planificada') {
            $this->addError('vehiculo_id', 'Solo puede modificarse una ruta planificada.');
            return;
        }

        foreach ($datos as $campo => $valor) {
            if ($valor === '') {
                $datos[$campo] = null;
            }
        }

        $this->ruta->update($datos);

        $this->cancelar();
        session()->flash('ok', 'Ruta actualizada.');
        $this->dispatch('ruta-actualizada');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'vehiculos' => Vehiculo::where('estado', 'disponible')->orderBy('placa')
                ->get(['id', 'placa', 'marca', 'capacidad_balones']),
            'empleados' => Empleado::with('usuario')->where('activo', true)->get(),
            'carga' => $this->ruta ? (int) $this->ruta->pedidos()->sum('cantidad') : 0,
            'capacidad' => $this->vehiculo_id
                ? Vehiculo::whereKey($this->vehiculo_id)->value('capacidad_balones')
                : null,
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if (! $ruta)
        <p class="text-sm text-gray-500">Pulsa Planificar en una ruta para asignarle vehículo, conductor y horario.</p>
    @else
        <form wire:submit="guardar" class="space-y-4">
            <h2 class="text-lg font-bold">Planificar {{ $ruta->numero_ruta }}</h2>
            <p class="text-sm">Zona {{ $ruta->zona }}. Carga actual: {{ $carga }} balones.</p>

            <div>
                <label class="block text-sm font-medium">Vehículo</label>
                <select wire:model.live="vehiculo_id" class="w-full border rounded px-3 py-2">
                    <option value="">Sin vehículo</option>
                    @foreach ($vehiculos as $v)
                        <option value="{{ $v->id }}">{{ $v->placa }} - {{ $v->marca }} (capacidad {{ $v->capacidad_balones }})</option>
                    @endforeach
                </select>
                @error('vehiculo_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @if ($capacidad !== null && $carga > $capacidad)
                    <p class="text-xs text-amber-700">La carga ({{ $carga }}) supera la capacidad del vehículo ({{ $capacidad }}): la ruta no podrá iniciarse.</p>
                @endif
            </div>

            <div>
                <label class="block text-sm font-medium">Conductor</label>
                <select wire:model.live="empleado_id" class="w-full border rounded px-3 py-2">
                    <option value="">Sin conductor</option>
                    @foreach ($empleados as $e)
                        <option value="{{ $e->id }}">{{ $e->usuario->apellido }}, {{ $e->usuario->nombre }}</option>
                    @endforeach
                </select>
                @error('empleado_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium">Fecha y hora de inicio</label>
                <input type="datetime-local" wire:model.blur="fecha_inicio" class="w-full border rounded px-3 py-2">
                @error('fecha_inicio') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Guardar</button>
                <button type="button" wire:click="cancelar"
                        class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
            </div>
        </form>
    @endif
</div>
