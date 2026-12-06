<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Pedido;
use App\Models\User;
use App\Services\EntregaService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public $pedido_id = '';
    public $balones_entregados = '';
    public $balones_retornados = 0;
    public $observaciones = '';

    protected function rules(): array
    {
        return [
            'pedido_id' => ['required', 'exists:pedidos,id'],
            'balones_entregados' => ['required', 'integer', 'min:1'],
            'balones_retornados' => ['required', 'integer', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'pedido_id.required' => 'Elige el pedido que se entrega.',
            'balones_entregados.required' => 'Indica cuántos balones se entregaron.',
            'balones_entregados.integer' => 'Los balones entregados deben ser un número entero.',
            'balones_entregados.min' => 'Se debe entregar al menos 1 balón.',
            'balones_retornados.required' => 'RN-06: indica cuántos balones vacíos regresan (0 si ninguno).',
            'balones_retornados.integer' => 'Los balones retornados deben ser un número entero.',
            'balones_retornados.min' => 'Los balones retornados no pueden ser negativos.',
            'observaciones.max' => 'Las observaciones admiten como máximo 255 caracteres.',
        ];
    }

    public function updatedPedidoId($valor)
    {
        $this->balones_entregados = $valor ? Pedido::whereKey($valor)->value('cantidad') : '';
    }

    public function updated($propiedad)
    {
        $this->validateOnly($propiedad);
    }

    public function guardar(EntregaService $entregas)
    {
        Gate::authorize('registrar-entregas');

        $datos = $this->validate();
        $datos['user_id'] = auth()->id() ?? User::value('id');

        try {
            $entregas->registrar($datos);
        } catch (ReglaNegocioException $e) {
            $this->addError('pedido_id', $e->getMessage());
            return;
        }

        $this->reset();
        $this->resetValidation();
        session()->flash('ok', 'Entrega registrada; los vacíos devueltos ya suman al stock.');
        $this->dispatch('entrega-guardada');
    }

    public function with(): array
    {
        return [
            'pedidos' => Pedido::with(['cliente.usuario', 'balon', 'rutaEntrega'])
                ->where('estado', 'en_ruta')
                ->whereHas('rutaEntrega', fn ($r) => $r->where('estado', 'en_transito'))
                ->orderBy('ruta_id')
                ->get(),
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">Registrar entrega</h2>

        <div>
            <label class="block text-sm font-medium">Pedido en ruta</label>
            <select wire:model.live="pedido_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige un pedido</option>
                @foreach ($pedidos as $p)
                    <option value="{{ $p->id }}">
                        #{{ $p->id }} - {{ $p->cliente->usuario->apellido }} - {{ $p->cantidad }} x {{ $p->balon->codigo }} ({{ $p->rutaEntrega->numero_ruta }})
                    </option>
                @endforeach
            </select>
            @error('pedido_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium">Balones entregados</label>
            <input type="text" wire:model.blur="balones_entregados" class="w-full border rounded px-3 py-2">
            @error('balones_entregados') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium">Balones vacíos que regresan</label>
            <input type="text" wire:model.blur="balones_retornados" class="w-full border rounded px-3 py-2">
            @error('balones_retornados') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium">Observaciones (opcional)</label>
            <textarea rows="2" wire:model.blur="observaciones" class="w-full border rounded px-3 py-2"></textarea>
            @error('observaciones') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Registrar entrega</button>
            <button type="button" wire:click="$reset()"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
</div>
