<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Pedido;
use App\Services\CajaService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public ?Pedido $pedido = null;
    public $monto = '';
    public $metodo = 'efectivo';
    public $observacion = '';
    public $fecha_compromiso_pago = '';
    public $comentario = '';

    protected function rules(): array
    {
        return [
            'monto' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'metodo' => ['required', Rule::in(['efectivo', 'yape', 'plin', 'transferencia'])],
            'observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'monto.required' => 'Indica cuánto se cobra.',
            'monto.numeric' => 'El monto debe ser un número.',
            'monto.gt' => 'El monto debe ser mayor que cero.',
            'monto.decimal' => 'El monto admite como máximo 2 decimales.',
            'metodo.in' => 'Elige efectivo, Yape, Plin o transferencia.',
            'observacion.max' => 'El comentario admite como máximo 255 caracteres.',
            'fecha_compromiso_pago.date' => 'La fecha no es válida.',
            'comentario.max' => 'El comentario admite como máximo 500 caracteres.',
        ];
    }

    // Al pulsar Cobrar en la lista: abre el pedido y sube la página hasta este panel
    #[On('cobrar-pedido')]
    public function seleccionar($id)
    {
        $this->abrir($id);
        $this->js("document.getElementById('panel-cobro')?.scrollIntoView({ behavior: 'smooth', block: 'start' })");
    }

    public function abrir($id)
    {
        Gate::authorize('gestionar-caja');

        $this->pedido = Pedido::with(['cliente.usuario', 'balon'])->findOrFail($id);
        $this->monto = number_format(max($this->disponible(), 0), 2, '.', '');
        $this->metodo = 'efectivo';
        $this->observacion = '';
        $this->fecha_compromiso_pago = $this->pedido->fecha_compromiso_pago?->format('Y-m-d') ?? '';
        $this->comentario = $this->pedido->comentario ?? '';
        $this->resetValidation();
    }

    // Saldo que aún se puede cobrar (descuenta también lo reportado por verificar)
    private function disponible(): float
    {
        return round((float) $this->pedido->total - $this->pedido->pagado() - $this->pedido->porVerificar(), 2);
    }

    public function cobrar(CajaService $caja)
    {
        Gate::authorize('gestionar-caja');

        $datos = $this->validate();

        try {
            $caja->registrarPago($this->pedido, $datos + ['user_id' => auth()->id(), 'estado' => 'verificado']);
        } catch (ReglaNegocioException $e) {
            $this->addError('monto', $e->getMessage());
            return;
        }

        session()->flash('ok', 'Cobro registrado en caja.');
        $this->dispatch('pago-registrado');
        $this->abrir($this->pedido->id);
    }

    public function guardarCompromiso(CajaService $caja)
    {
        Gate::authorize('gestionar-caja');

        $this->validate([
            'fecha_compromiso_pago' => ['nullable', 'date'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        $caja->anotarCompromiso($this->pedido, $this->fecha_compromiso_pago, $this->comentario);

        session()->flash('ok', 'Compromiso de pago y comentario guardados.');
        $this->dispatch('pago-registrado');
        $this->abrir($this->pedido->id);
    }

    // Al verificar o rechazar un cobro de este pedido en la lista, el panel se cierra
    #[On('cobro-revisado')]
    public function cobroRevisado($pedidoId)
    {
        if ($this->pedido?->id == $pedidoId) {
            $this->cerrar();
        }
    }

    public function cerrar()
    {
        $this->reset();
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'pagos' => $this->pedido ? $this->pedido->pagos()->with('user')->latest('id')->get() : collect(),
            'pagado' => $this->pedido ? $this->pedido->pagado() : 0,
            'disponible' => $this->pedido ? $this->disponible() : 0,
        ];
    }
};
?>

<div id="panel-cobro" class="bg-white rounded-xl shadow p-5 md:ml-4 scroll-mt-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if (! $pedido)
        <h2 class="text-lg font-bold">Cobrar</h2>
        <p class="mt-2 text-sm text-gray-600">Elige un pedido de la lista con el botón Cobrar.</p>
    @else
        <div class="space-y-4">
            <div>
                <h2 class="text-lg font-bold">Pedido #{{ $pedido->id }}</h2>
                <div class="text-sm"><span class="font-medium">{{ $pedido->cliente->nombreMostrar() }}</span>{{ $pedido->cliente->nombre_comercial ? ' (' . $pedido->cliente->contacto() . ')' : '' }} · Tel. {{ $pedido->cliente->usuario->telefono }}</div>
                <div class="text-sm text-gray-600">{{ ucfirst($pedido->tipo_comprobante) }} {{ $pedido->numero_comprobante }}</div>

                {{-- Detalle: qué balón es y de dónde sale el total --}}
                <div class="mt-2 rounded border bg-gray-50 px-3 py-2 text-sm">
                    <div class="font-semibold">{{ $pedido->cantidad }} x Balón {{ $pedido->balon->descripcion() }}</div>
                    <div class="text-gray-600">{{ $pedido->cantidad }} x S/ {{ number_format($pedido->precio_unitario, 2) }} = S/ {{ number_format($pedido->cantidad * $pedido->precio_unitario, 2) }}</div>
                    @if ($pedido->descuento > 0)
                        <div class="text-green-700">Vale FISE: - S/ {{ number_format($pedido->descuento, 2) }}</div>
                    @endif
                </div>
                <div class="mt-2 grid grid-cols-3 gap-2 text-sm">
                    <div class="rounded bg-gray-50 p-2">Total<br><strong>S/ {{ number_format($pedido->total, 2) }}</strong></div>
                    <div class="rounded bg-gray-50 p-2">Pagado<br><strong>S/ {{ number_format($pagado, 2) }}</strong></div>
                    <div class="rounded bg-gray-50 p-2">Saldo<br><strong class="{{ $pedido->total - $pagado > 0 ? 'text-red-700' : 'text-green-700' }}">S/ {{ number_format($pedido->total - $pagado, 2) }}</strong></div>
                </div>
            </div>

            @if ($disponible > 0)
                <form wire:submit="cobrar" class="space-y-3 border-t pt-3">
                    <h3 class="font-semibold">Registrar cobro</h3>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-sm font-medium">Monto (S/)</label>
                            <input type="text" wire:model.blur="monto" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Método</label>
                            <select wire:model="metodo" class="w-full border rounded px-3 py-2">
                                <option value="efectivo">Efectivo</option>
                                <option value="yape">Yape</option>
                                <option value="plin">Plin</option>
                                <option value="transferencia">Transferencia</option>
                            </select>
                        </div>
                    </div>
                    @error('monto') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('metodo') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="text-xs text-gray-600">Puede ser un pago a cuenta (por ejemplo el 50 %); el resto queda como saldo.</p>
                    <div>
                        <label class="block text-sm font-medium">Comentario del cobro (opcional)</label>
                        <input type="text" wire:model.blur="observacion" placeholder="Ej.: pagó la mitad, completa el viernes"
                               class="w-full border rounded px-3 py-2">
                        @error('observacion') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Registrar cobro</button>
                </form>
            @elseif ($pedido->total - $pagado > 0)
                <p class="rounded bg-amber-50 px-3 py-2 text-sm text-amber-800">El saldo ya está cubierto por cobros que faltan verificar.</p>
            @endif

            @if ($pedido->total - $pagado > 0)
                <form wire:submit="guardarCompromiso" class="space-y-3 border-t pt-3">
                    <h3 class="font-semibold">Pago pendiente</h3>
                    <div>
                        <label class="block text-sm font-medium">Fecha en que el cliente pagará</label>
                        <input type="date" wire:model="fecha_compromiso_pago" class="w-full border rounded px-3 py-2">
                        @error('fecha_compromiso_pago') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Comentario del pedido</label>
                        <textarea rows="2" wire:model="comentario" placeholder="Ej.: no entregó el balón vacío; pagará en la tarde"
                                  class="w-full border rounded px-3 py-2"></textarea>
                        @error('comentario') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar</button>
                </form>
            @endif

            <div class="border-t pt-3">
                <h3 class="mb-1 font-semibold">Historial de cobros</h3>
                @forelse ($pagos as $pg)
                    <div wire:key="historial-{{ $pg->id }}" class="border-b py-1 text-sm">
                        <span class="font-semibold">S/ {{ number_format($pg->monto, 2) }}</span> {{ ucfirst($pg->metodo) }}
                        <span class="rounded px-1 text-xs {{ ['verificado' => 'bg-green-100 text-green-800', 'por_verificar' => 'bg-amber-100 text-amber-800', 'rechazado' => 'bg-red-100 text-red-800'][$pg->estado] }}">{{ str_replace('_', ' ', $pg->estado) }}</span>
                        @if ($pg->captura)
                            <a href="{{ route('capturas.show', $pg) }}" target="_blank" class="text-xs text-blue-700 underline">captura</a>
                        @endif
                        <div class="text-xs text-gray-500">{{ $pg->created_at->format('d/m/Y H:i') }} · {{ $pg->user->name }}{{ $pg->observacion ? ' · ' . $pg->observacion : '' }}</div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Aún no hay cobros.</p>
                @endforelse
            </div>

            <button type="button" wire:click="cerrar" class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cerrar</button>
        </div>
    @endif
</div>
