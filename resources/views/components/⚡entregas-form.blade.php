<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Pedido;
use App\Services\EntregaService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public $pedido_id = '';
    public $balones_entregados = '';
    public $balones_retornados = 0;
    public $metodo_pago = '';          // vacío = no pagó al entregar
    public $monto_cobrado = '';
    public $captura;                   // foto del Yape/Plin
    public $observaciones = '';

    protected function rules(): array
    {
        return [
            'pedido_id' => ['required', 'exists:pedidos,id'],
            'balones_entregados' => ['required', 'integer', 'min:1'],
            'balones_retornados' => ['required', 'integer', 'min:0'],
            'metodo_pago' => ['nullable', Rule::in(['efectivo', 'yape', 'plin', 'transferencia'])],
            'monto_cobrado' => ['nullable', 'required_with:metodo_pago', 'numeric', 'gt:0', 'decimal:0,2'],
            'captura' => ['nullable', Rule::requiredIf(in_array($this->metodo_pago, ['yape', 'plin', 'transferencia'])), 'image', 'max:4096'],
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
            'balones_retornados.required' => 'RN-06: indica cuántos balones vacíos te entregaron (0 si ninguno).',
            'balones_retornados.integer' => 'Los balones vacíos deben ser un número entero.',
            'balones_retornados.min' => 'Los balones vacíos no pueden ser negativos.',
            'monto_cobrado.required_with' => 'Indica cuánto te pagaron.',
            'monto_cobrado.numeric' => 'El monto debe ser un número.',
            'monto_cobrado.gt' => 'El monto debe ser mayor que cero.',
            'monto_cobrado.decimal' => 'El monto admite como máximo 2 decimales.',
            'captura.required' => 'Toma una foto de la captura del pago.',
            'captura.image' => 'La captura debe ser una imagen.',
            'captura.max' => 'La imagen no debe pasar de 4 MB.',
            'observaciones.max' => 'El comentario admite como máximo 255 caracteres.',
        ];
    }

    // Desde Rutas, el botón "Registrar entrega" abre esta página con el pedido ya elegido
    public function mount()
    {
        $id = request()->integer('pedido');

        if ($id && $this->pedidosEntregables()->whereKey($id)->exists()) {
            $this->pedido_id = $id;
            $this->updatedPedidoId($id);
        }
    }

    public function updatedPedidoId($valor)
    {
        $pedido = $valor ? Pedido::find($valor) : null;

        $this->balones_entregados = $pedido?->cantidad ?? '';
        $this->balones_retornados = $pedido?->cantidad ?? 0;   // lo normal: un vacío por cada lleno
        $this->monto_cobrado = $pedido ? number_format(max($pedido->total - $pedido->pagado() - $pedido->porVerificar(), 0), 2, '.', '') : '';
    }

    public function updated($propiedad)
    {
        $this->validateOnly($propiedad);
    }

    // Pedidos en ruta que esta persona puede entregar (el repartidor, solo los de sus rutas)
    private function pedidosEntregables()
    {
        $user = auth()->user();

        return Pedido::with(['cliente.usuario', 'balon', 'rutaEntrega'])
            ->where('estado', 'en_ruta')
            ->whereHas('rutaEntrega', function ($r) use ($user) {
                $r->where('estado', 'en_transito');
                if ($user->rol === 'repartidor') {
                    $r->where('empleado_id', $user->empleado_id ?? 0);
                }
            })
            ->orderBy('ruta_id');
    }

    public function guardar(EntregaService $entregas)
    {
        Gate::authorize('entregas.registrar');

        $datos = $this->validate();

        // El repartidor solo entrega pedidos de sus rutas
        abort_unless($this->pedidosEntregables()->whereKey($this->pedido_id)->exists(), 403);

        $datos['user_id'] = auth()->id();
        $datos['estado_pago'] = Gate::allows('caja.verificar') ? 'verificado' : 'por_verificar';
        $datos['monto_cobrado'] = $this->metodo_pago ? $this->monto_cobrado : 0;
        $datos['captura'] = $this->captura && $this->metodo_pago ? $this->captura->store('capturas', 'local') : null;

        try {
            $entregas->registrar($datos);
        } catch (ReglaNegocioException $e) {
            $this->addError('pedido_id', $e->getMessage());
            return;
        }

        $this->reset();
        $this->resetValidation();
        session()->flash('ok', 'Entrega registrada; los vacíos suman al stock y el cobro pasa a caja.');
        $this->dispatch('entrega-guardada');
    }

    public function with(): array
    {
        $pedido = $this->pedido_id ? Pedido::find($this->pedido_id) : null;

        return [
            'pedidos' => $this->pedidosEntregables()->get(),
            'pedido' => $pedido,
            'saldo' => $pedido ? round($pedido->total - $pedido->pagado() - $pedido->porVerificar(), 2) : null,
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">Registrar entrega</h2>

        <div>
            <label class="block text-sm font-medium">Pedido en ruta</label>
            <select wire:model.live="pedido_id" class="w-full border rounded px-3 py-2">
                <option value="">{{ $pedidos->isEmpty() ? 'No tienes pedidos en ruta' : 'Elige un pedido' }}</option>
                @foreach ($pedidos as $p)
                    <option value="{{ $p->id }}">
                        #{{ $p->id }} - {{ $p->cliente->nombreMostrar() }} - {{ $p->cantidad }} x {{ $p->balon->descripcion() }} ({{ $p->rutaEntrega->numero_ruta }})
                    </option>
                @endforeach
            </select>
            @error('pedido_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            @if ($pedido)
                <div class="mt-2 rounded bg-gray-50 px-3 py-2 text-sm">
                    <div>{{ $pedido->direccion_entrega }}</div>
                    <div>Total S/ {{ number_format($pedido->total, 2) }} · <strong>Por cobrar S/ {{ number_format($saldo, 2) }}</strong></div>
                    @if ($pedido->usa_fise)
                        <div class="text-green-700">Usa vale FISE: pide el vale {{ $pedido->codigo_vale_fise }} y el DNI {{ $pedido->dni_beneficiario_fise }}.</div>
                    @endif
                    @if ($pedido->comentario)
                        <div class="italic text-gray-600">"{{ $pedido->comentario }}"</div>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-sm font-medium">Balones entregados</label>
                <input type="text" wire:model.blur="balones_entregados" class="w-full border rounded px-3 py-2">
                @error('balones_entregados') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Vacíos recibidos</label>
                <input type="text" wire:model.blur="balones_retornados" class="w-full border rounded px-3 py-2">
                @error('balones_retornados') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Cobro en el domicilio --}}
        <div class="rounded border px-3 py-2 space-y-2">
            <label class="block text-sm font-medium">¿Cómo pagó?</label>
            <select wire:model.live="metodo_pago" class="w-full border rounded px-3 py-2">
                <option value="">No pagó al entregar (paga después)</option>
                <option value="efectivo">Efectivo</option>
                <option value="yape">Yape</option>
                <option value="plin">Plin</option>
                <option value="transferencia">Transferencia</option>
            </select>

            @if ($metodo_pago)
                <div>
                    <label class="block text-sm font-medium">Monto recibido (S/)</label>
                    <input type="text" wire:model.blur="monto_cobrado" class="w-full border rounded px-3 py-2">
                    @error('monto_cobrado') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            @if (in_array($metodo_pago, ['yape', 'plin', 'transferencia']))
                <div>
                    <label class="block text-sm font-medium">Foto de la captura del pago</label>
                    <input type="file" wire:model="captura" accept="image/*" capture="environment" class="w-full text-sm">
                    <div wire:loading wire:target="captura" class="text-xs text-gray-500">Subiendo imagen...</div>
                    @error('captura') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif
            @cannot('caja.verificar')
                <p class="text-xs text-gray-600">La recepcionista verificará este cobro en caja.</p>
            @endcannot
        </div>

        <div>
            <label class="block text-sm font-medium">Comentario (opcional)</label>
            <textarea rows="2" wire:model.blur="observaciones" placeholder="Ej.: no entregó el balón vacío, pagó con Yape, paga el viernes"
                      class="w-full border rounded px-3 py-2"></textarea>
            @error('observaciones') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-2">
            <button type="submit" wire:loading.attr="disabled" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Registrar entrega</button>
            <button type="button" wire:click="$set('pedido_id', '')"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
</div>
