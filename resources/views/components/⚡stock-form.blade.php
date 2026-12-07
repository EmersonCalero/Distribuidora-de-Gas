<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Almacen;
use App\Models\Balon;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Services\StockService;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public $modo = 'cambio';        // 'cambio' o 'ajuste'
    public $balon_id = '';
    public $almacen_id = '';
    public $desde = 'lleno';
    public $hacia = 'mantenimiento';
    public $tipo = 'entrada';
    public $estado_balon = 'lleno';
    public $cantidad = '';
    public $observacion = '';

    protected function rules(): array
    {
        $estados = ['lleno', 'vacio', 'mantenimiento', 'mal_estado'];

        $comunes = [
            'balon_id' => ['required', 'exists:balones,id'],
            'almacen_id' => ['required', 'exists:almacenes,id'],
            'cantidad' => ['required', 'integer', 'min:1'],
            'observacion' => ['required', 'string', 'max:255'],
        ];

        if ($this->modo === 'cambio') {
            return $comunes + [
                'desde' => ['required', Rule::in($estados)],
                'hacia' => ['required', Rule::in($estados), 'different:desde'],
            ];
        }

        return $comunes + [
            'tipo' => ['required', Rule::in(['entrada', 'salida'])],
            'estado_balon' => ['required', Rule::in($estados)],
        ];
    }

    protected function messages(): array
    {
        return [
            'balon_id.required' => 'Elige el balón.',
            'almacen_id.required' => 'Elige el almacén.',
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad debe ser al menos 1.',
            'observacion.required' => 'RN-03: debes escribir el motivo del movimiento.',
            'observacion.max' => 'El motivo admite como máximo 255 caracteres.',
            'hacia.different' => 'El estado de destino debe ser distinto al de origen.',
        ];
    }

    public function updated($propiedad)
    {
        $this->validateOnly($propiedad);
    }

    public function guardar(StockService $stock)
    {
        Gate::authorize('registrar-movimiento');

        $datos = $this->validate();

        // Mientras no haya inicio de sesión, el movimiento se registra a nombre del primer usuario (admin)
        $datos['user_id'] = auth()->id() ?? User::value('id');

        try {
            if ($this->modo === 'cambio') {
                $stock->cambiarEstado($datos);
            } else {
                $stock->mover($datos + ['motivo' => 'ajuste']);
            }
        } catch (ReglaNegocioException $e) {
            $this->addError('cantidad', $e->getMessage());
            return;
        }

        $this->reset(['cantidad', 'observacion']);
        $this->resetValidation();
        session()->flash('ok', 'Stock actualizado correctamente.');
        $this->dispatch('stock-actualizado');
        $this->dispatch('movimiento-registrado');
    }

    // Limpia todas las casillas y los errores del movimiento
    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'almacenes' => Almacen::orderBy('nombre')->get(['id', 'nombre']),
            'balones' => Balon::orderBy('capacidad_kg')->orderBy('marca')->orderBy('tipo')->get(['id', 'codigo', 'marca', 'tipo', 'capacidad_kg']),
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">Movimiento de stock</h2>

        <div class="flex gap-6 text-sm">
            <label class="flex items-center gap-2"><input type="radio" wire:model.live="modo" value="cambio"> Cambio de estado</label>
            <label class="flex items-center gap-2"><input type="radio" wire:model.live="modo" value="ajuste"> Entrada o salida</label>
        </div>

        <div>
            <label class="block text-sm font-medium">Almacén</label>
            <select wire:model.live="almacen_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige un almacén</option>
                @foreach ($almacenes as $a)
                    <option value="{{ $a->id }}">{{ $a->nombre }}</option>
                @endforeach
            </select>
            @error('almacen_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium">Balón</label>
            <select wire:model.live="balon_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige un balón</option>
                @foreach ($balones as $b)
                    <option value="{{ $b->id }}">{{ $b->descripcion() }} ({{ $b->codigo }})</option>
                @endforeach
            </select>
            @error('balon_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @php $estados = ['lleno' => 'Lleno', 'vacio' => 'Vacío', 'mantenimiento' => 'En mantenimiento', 'mal_estado' => 'En mal estado']; @endphp

        @if ($modo === 'cambio')
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-sm font-medium">Pasa de</label>
                    <select wire:model.live="desde" class="w-full border rounded px-3 py-2">
                        @foreach ($estados as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium">A</label>
                    <select wire:model.live="hacia" class="w-full border rounded px-3 py-2">
                        @foreach ($estados as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                    @error('hacia') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        @else
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-sm font-medium">Tipo</label>
                    <select wire:model.live="tipo" class="w-full border rounded px-3 py-2">
                        <option value="entrada">Entrada</option>
                        <option value="salida">Salida</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium">Estado</label>
                    <select wire:model.live="estado_balon" class="w-full border rounded px-3 py-2">
                        @foreach ($estados as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif

        <div>
            <label class="block text-sm font-medium">Cantidad</label>
            <input type="text" wire:model.blur="cantidad" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('cantidad') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium">Motivo</label>
            <textarea rows="2" wire:model.blur="observacion" class="w-full border rounded px-3 py-2"></textarea>
            @error('observacion') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-2">
            <button type="submit" wire:loading.attr="disabled" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Guardar</button>
            <button type="button" wire:click="cancelar"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
</div>
