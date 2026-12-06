<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Balon;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\StockBalon;
use App\Services\PedidoService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Pedido $pedido = null;   // null = crear; con pedido = editar
    public $cliente_id = '';
    public $empleado_id = '';
    public $balon_id = '';
    public $cantidad = '';

    // Mismas reglas que App\Http\Requests\PedidoRequest
    protected function rules(): array
    {
        return [
            'cliente_id' => ['required', 'exists:clientes,id'],
            'empleado_id' => ['required', Rule::exists('empleados', 'id')->where('activo', true)],
            'balon_id' => ['required', 'exists:balones,id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'cliente_id.required' => 'Elige el cliente.',
            'empleado_id.required' => 'Elige el empleado que registra el pedido.',
            'empleado_id.exists' => 'El empleado indicado no existe o está inactivo.',
            'balon_id.required' => 'Elige el balón.',
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'El pedido debe tener al menos 1 balón.',
            'cantidad.max' => 'Un pedido no puede superar los 1000 balones.',
        ];
    }

    public function updated($propiedad)
    {
        $this->validateOnly($propiedad);
    }

    public function guardar(PedidoService $pedidos)
    {
        Gate::authorize('gestionar-pedidos');

        $datos = $this->validate();

        try {
            if ($this->pedido) {
                $pedidos->actualizar($this->pedido, $datos);
            } else {
                $pedidos->crear($datos);
            }
        } catch (ReglaNegocioException $e) {
            $this->addError('cliente_id', $e->getMessage());   // RN-05, RN-09...
            return;
        }

        $this->cancelar();
        session()->flash('ok', 'Pedido guardado correctamente.');
        $this->dispatch('pedido-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    #[On('editar-pedido')]
    public function editar($id)
    {
        Gate::authorize('gestionar-pedidos');

        $this->pedido = Pedido::findOrFail($id);
        $this->fill([
            'cliente_id' => $this->pedido->cliente_id,
            'empleado_id' => $this->pedido->empleado_id,
            'balon_id' => $this->pedido->balon_id,
            'cantidad' => $this->pedido->cantidad,
        ]);
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'clientes' => Cliente::with('usuario')->where('activo', true)->get()
                ->sortBy(fn ($c) => $c->usuario->apellido),
            'empleados' => Empleado::with('usuario')->where('activo', true)->get(),
            'balones' => Balon::where('estado', 'activo')->orderBy('codigo')
                ->get(['id', 'codigo', 'marca', 'precio_venta']),
            'disponibles' => $this->balon_id
                ? (int) StockBalon::where('balon_id', $this->balon_id)->sum('stock_llenos')
                : null,
            'precio' => $this->balon_id
                ? Balon::whereKey($this->balon_id)->value('precio_venta')
                : null,
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 ml-4">
    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $pedido ? 'Editar pedido #' . $pedido->id : 'Nuevo pedido' }}</h2>

        <div>
            <label class="block text-sm font-medium">Cliente</label>
            <select wire:model.live="cliente_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige un cliente</option>
                @foreach ($clientes as $c)
                    <option value="{{ $c->id }}">{{ $c->usuario->apellido }}, {{ $c->usuario->nombre }} - {{ $c->zona }}{{ $c->es_frecuente ? ' (frecuente)' : '' }}</option>
                @endforeach
            </select>
            @error('cliente_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium">Empleado que registra</label>
            <select wire:model.live="empleado_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige un empleado</option>
                @foreach ($empleados as $e)
                    <option value="{{ $e->id }}">{{ $e->usuario->apellido }}, {{ $e->usuario->nombre }} ({{ $e->cargo }})</option>
                @endforeach
            </select>
            @error('empleado_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium">Balón</label>
            <select wire:model.live="balon_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige un balón</option>
                @foreach ($balones as $b)
                    <option value="{{ $b->id }}">{{ $b->codigo }} - {{ $b->marca }} (S/ {{ number_format($b->precio_venta, 2) }})</option>
                @endforeach
            </select>
            @error('balon_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium">Cantidad</label>
            <input type="text" wire:model.blur="cantidad" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('cantidad') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            @if ($disponibles !== null)
                <p class="mt-1 text-xs text-gray-600">Balones llenos en todos los almacenes: {{ $disponibles }}</p>
                @if (is_numeric($cantidad) && $cantidad > $disponibles)
                    <p class="text-xs text-amber-700">Hay menos balones llenos que los pedidos: se podrá registrar, pero no confirmar.</p>
                @endif
            @endif

            @if ($precio !== null && is_numeric($cantidad) && $cantidad > 0)
                <p class="mt-1 text-sm font-medium">Total: S/ {{ number_format($cantidad * $precio, 2) }}</p>
            @endif
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Guardar</button>
            <button type="button" wire:click="cancelar"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
</div>
