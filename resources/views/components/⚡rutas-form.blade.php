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
            'vehiculo_id.exists' => 'La moto indicada no existe.',
            'empleado_id.exists' => 'El repartidor indicado no existe o está inactivo.',
            'fecha_inicio.date' => 'La fecha y hora de inicio no son válidas.',
        ];
    }

    public function updated($propiedad)
    {
        $this->validateOnly($propiedad);
    }

    // Al elegir al repartidor se pone su moto (si la tiene y no está en mantenimiento)
    public function updatedEmpleadoId($valor)
    {
        $moto = $valor ? Vehiculo::where('empleado_id', $valor)->where('estado', '!=', 'mantenimiento')->first() : null;
        if ($moto) {
            $this->vehiculo_id = $moto->id;
        }
    }

    #[On('editar-ruta')]
    public function editar($id)
    {
        Gate::authorize('rutas.planificar');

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
        Gate::authorize('rutas.planificar');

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
            // Motos libres de la sede de la ruta (y la que ya tiene elegida)
            'vehiculos' => Vehiculo::with('empleado.usuario')
                ->where(fn ($q) => $q->where('estado', 'disponible')->orWhere('id', $this->vehiculo_id ?: 0))
                ->when($this->ruta?->almacen_id, fn ($q, $sede) => $q->where(fn ($w) => $w->where('almacen_id', $sede)->orWhereNull('almacen_id')))
                ->orderBy('placa')->get(),
            // Conductores: repartidores activos de la sede de la ruta
            'empleados' => Empleado::with('usuario')->where('activo', true)
                ->where('cargo', 'like', '%repartidor%')
                ->when($this->ruta?->almacen_id, fn ($q, $sede) => $q->where('almacen_id', $sede))
                ->get(),
            // Viajes que hará con la moto elegida (2 balones de 10 kg por viaje o 1 de 45 kg)
            'carga' => $this->ruta?->textoCarga($this->vehiculo_id ? Vehiculo::whereKey($this->vehiculo_id)->value('capacidad_balones') : null),
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if (! $ruta)
        <p class="text-sm text-gray-500">Pulsa Planificar en una ruta para asignarle repartidor, moto y horario.</p>
    @else
        <form wire:submit="guardar" class="space-y-4">
            <h2 class="text-lg font-bold">Planificar {{ $ruta->numero_ruta }}</h2>
            <p class="text-sm">Zona {{ $ruta->zona }}{{ $ruta->almacen ? ' · sale de ' . $ruta->almacen->nombre : '' }}. Carga: {{ $carga }}.</p>

            <div>
                <label class="block text-sm font-medium">Repartidor</label>
                <select wire:model.live="empleado_id" class="w-full border rounded px-3 py-2">
                    <option value="">Sin repartidor</option>
                    @foreach ($empleados as $e)
                        <option value="{{ $e->id }}">{{ $e->usuario->apellido }}, {{ $e->usuario->nombre }}</option>
                    @endforeach
                </select>
                @error('empleado_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium">Moto</label>
                <select wire:model.live="vehiculo_id" class="w-full border rounded px-3 py-2">
                    <option value="">Sin moto</option>
                    @foreach ($vehiculos as $v)
                        <option value="{{ $v->id }}">{{ $v->nombre() }}{{ $v->empleado ? ' (de ' . $v->empleado->usuario->nombre . ')' : '' }}</option>
                    @endforeach
                </select>
                @error('vehiculo_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <p class="text-xs text-gray-500">Si la dejas vacía, al iniciar la ruta el repartidor sale en su propia moto.</p>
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
