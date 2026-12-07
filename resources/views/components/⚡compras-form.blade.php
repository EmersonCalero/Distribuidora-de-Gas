<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Almacen;
use App\Models\Balon;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Services\CompraService;
use Livewire\Component;

new class extends Component
{
    public $proveedor_id = '';
    public $balon_id = '';
    public $almacen_id = '';
    public $cantidad = '';
    public $precio_unitario = '';

    protected function rules(): array
    {
        return [
            'proveedor_id' => ['required', 'exists:proveedores,id'],
            'balon_id' => ['required', 'exists:balones,id'],
            'almacen_id' => ['required', 'exists:almacenes,id'],
            'cantidad' => ['required', 'integer', 'min:1'],
            'precio_unitario' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ];
    }

    protected function messages(): array
    {
        return [
            'proveedor_id.required' => 'Elige el proveedor.',
            'balon_id.required' => 'Elige el balón.',
            'almacen_id.required' => 'Elige el almacén.',
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'Debe comprarse al menos 1 balón.',
            'precio_unitario.required' => 'El precio unitario es obligatorio.',
            'precio_unitario.numeric' => 'El precio debe ser un número.',
            'precio_unitario.min' => 'El precio debe ser mayor que 0.',
        ];
    }

    public function updated($propiedad)
    {
        $this->validateOnly($propiedad);
    }

    public function guardar(CompraService $servicio)
    {
        Gate::authorize('registrar-movimiento');

        $datos = $this->validate();
        $datos['user_id'] = auth()->id() ?? User::value('id');

        try {
            $servicio->registrar($datos);
        } catch (ReglaNegocioException $e) {
            $this->addError('cantidad', $e->getMessage());   // por ejemplo RN-11: supera la capacidad
            return;
        }

        $this->reset();
        $this->resetValidation();
        session()->flash('ok', 'Compra registrada y stock actualizado.');
        $this->dispatch('compra-guardada');
    }

    // Limpia todas las casillas y los errores de la compra
    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'proveedores' => Proveedor::orderBy('razon_social')->get(['id', 'razon_social']),
            'balones' => Balon::where('estado', 'activo')->orderBy('capacidad_kg')->orderBy('marca')->orderBy('tipo')->get(['id', 'codigo', 'marca', 'tipo', 'capacidad_kg']),
            'almacenes' => Almacen::orderBy('nombre')->get(['id', 'nombre']),
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">Nueva compra</h2>

        <div>
            <label class="block text-sm font-medium">Proveedor</label>
            <select wire:model.live="proveedor_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige un proveedor</option>
                @foreach ($proveedores as $p)
                    <option value="{{ $p->id }}">{{ $p->razon_social }}</option>
                @endforeach
            </select>
            @error('proveedor_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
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

        <div>
            <label class="block text-sm font-medium">Almacén de destino</label>
            <select wire:model.live="almacen_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige un almacén</option>
                @foreach ($almacenes as $a)
                    <option value="{{ $a->id }}">{{ $a->nombre }}</option>
                @endforeach
            </select>
            @error('almacen_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-sm font-medium">Cantidad</label>
                <input type="text" wire:model.blur="cantidad" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
                @error('cantidad') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Precio unitario (S/)</label>
                <input type="number" step="0.01" wire:model.blur="precio_unitario" class="w-full border rounded px-3 py-2">
                @error('precio_unitario') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" wire:loading.attr="disabled" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Registrar compra</button>
            <button type="button" wire:click="cancelar"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
</div>
