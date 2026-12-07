<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Almacen;
use App\Models\Pedido;
use App\Models\StockBalon;
use App\Models\User;
use App\Services\PedidoService;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Pedido $pedido = null;
    public $almacen_id = '';

    #[On('confirmar-pedido')]
    public function abrir($id)
    {
        $this->pedido = Pedido::with(['balon', 'cliente.usuario'])->findOrFail($id);
        $this->almacen_id = $this->pedido->almacen_id ?? '';   // por defecto, la sede que lo despacha
        $this->resetValidation();
    }

    public function cerrar()
    {
        $this->reset();
        $this->resetValidation();
    }

    public function confirmar(PedidoService $pedidos)
    {
        Gate::authorize('pedidos.confirmar');

        $this->validate(
            ['almacen_id' => ['required', 'exists:almacenes,id']],
            ['almacen_id.required' => 'Elige el almacén del que saldrán los balones.']
        );

        try {
            // Mientras no haya inicio de sesión, se usa el primer usuario (admin)
            $pedidos->confirmar($this->pedido, (int) $this->almacen_id, auth()->id() ?? User::value('id'));
        } catch (ReglaNegocioException $e) {
            $this->addError('almacen_id', $e->getMessage());   // RN-01, RN-02, RN-05...
            return;
        }

        $this->cerrar();
        $this->dispatch('pedido-aviso', mensaje: 'Pedido confirmado y stock descontado.');
        $this->dispatch('pedido-guardado');
    }

    public function with(): array
    {
        return [
            'almacenes' => Almacen::orderBy('nombre')->get(['id', 'nombre']),
            'stocks' => $this->pedido
                ? StockBalon::where('balon_id', $this->pedido->balon_id)->pluck('stock_llenos', 'almacen_id')
                : collect(),
        ];
    }
};
?>

<div>
    @if ($pedido)
        <div class="mb-4 md:ml-4 space-y-3 rounded-xl border-2 border-green-500 bg-white p-5 shadow">
            <h2 class="text-lg font-bold">Confirmar pedido #{{ $pedido->id }}</h2>
            <p class="text-sm">
                {{ $pedido->cantidad }} x balón {{ $pedido->balon->descripcion() }} para
                {{ $pedido->cliente->nombreMostrar() }}
            </p>

            <select wire:model.live="almacen_id" class="w-full rounded border px-3 py-2">
                <option value="">Elige el almacén de origen</option>
                @foreach ($almacenes as $a)
                    @php $llenos = $stocks[$a->id] ?? 0; @endphp
                    <option value="{{ $a->id }}" @disabled($llenos < $pedido->cantidad)>
                        {{ $a->nombre }} - {{ $llenos }} llenos disponibles
                    </option>
                @endforeach
            </select>
            @error('almacen_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            <div class="flex gap-2">
                <button type="button" wire:click="confirmar"
                        class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Confirmar pedido</button>
                <button type="button" wire:click="cerrar"
                        class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cerrar</button>
            </div>
        </div>
    @endif
</div>
