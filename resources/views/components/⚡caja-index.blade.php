<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Pago;
use App\Models\Pedido;
use App\Services\CajaService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public $buscar = '';

    // debe = pendiente o parcial; también se puede ver solo uno de ellos o los pagados
    #[Url(as: 'pago', except: 'debe')]
    public $estado_pago = 'debe';

    public $motivos = [];   // motivo de rechazo escrito por cada cobro
    public $mensaje = '';
    public $error = '';

    public function updating($propiedad)
    {
        if (in_array($propiedad, ['buscar', 'estado_pago'])) {
            $this->resetPage();
        }
    }

    #[On('pago-registrado')]
    public function refrescar()
    {
    }

    public function verificar(int $id, CajaService $caja)
    {
        Gate::authorize('caja.verificar');
        $this->mensaje = $this->error = '';

        $pago = Pago::findOrFail($id);

        try {
            $caja->verificar($pago, auth()->id());
        } catch (ReglaNegocioException $e) {
            $this->error = $e->getMessage();
            return;
        }

        $this->mensaje = 'Cobro verificado: ya cuenta en caja.';
        $this->dispatch('cobro-revisado', pedidoId: $pago->pedido_id);
    }

    public function rechazar(int $id, CajaService $caja)
    {
        Gate::authorize('caja.verificar');
        $this->mensaje = $this->error = '';

        $pago = Pago::findOrFail($id);

        try {
            $caja->rechazar($pago, auth()->id(), $this->motivos[$id] ?? null);
        } catch (ReglaNegocioException $e) {
            $this->error = $e->getMessage();
            return;
        }

        unset($this->motivos[$id]);
        $this->mensaje = 'Cobro rechazado: no cuenta para el saldo del pedido.';
        $this->dispatch('cobro-revisado', pedidoId: $pago->pedido_id);
    }

    public function with(): array
    {
        $consulta = Pedido::query()
            ->with(['cliente.usuario', 'balon', 'almacen'])
            ->withSum(['pagos as pagado' => fn ($q) => $q->where('estado', 'verificado')], 'monto')
            ->withSum(['pagos as por_verificar' => fn ($q) => $q->where('estado', 'por_verificar')], 'monto')
            ->where('estado', '!=', 'cancelado');

        match ($this->estado_pago) {
            'debe' => $consulta->whereIn('estado_pago', ['pendiente', 'parcial']),
            'deuda' => $consulta->where('estado', 'entregado')->whereIn('estado_pago', ['pendiente', 'parcial']),
            'en_curso' => $consulta->whereIn('estado', ['pendiente', 'confirmado', 'en_ruta']),
            '' => null,
            default => $consulta->where('estado_pago', $this->estado_pago),
        };

        if ($this->buscar) {
            $consulta->whereHas('cliente', function ($c) {
                $c->where('nombre_comercial', 'like', '%' . $this->buscar . '%')
                  ->orWhereHas('usuario', function ($u) {
                $u->where('nombre', 'like', '%' . $this->buscar . '%')
                  ->orWhere('apellido', 'like', '%' . $this->buscar . '%')
                  ->orWhere('telefono', 'like', '%' . $this->buscar . '%')
                  ->orWhere('dni', 'like', '%' . $this->buscar . '%');
            });
            });
        }

        // Cierre de caja del día: lo verificado hoy, por método
        $hoy = Pago::where('estado', 'verificado')->whereDate('updated_at', today())
            ->selectRaw('metodo, SUM(monto) as total')->groupBy('metodo')->pluck('total', 'metodo');

        return [
            'pedidos' => $consulta->orderByRaw('fecha_compromiso_pago IS NULL, fecha_compromiso_pago')->latest('id')->paginate(10),
            'porVerificar' => Pago::with(['pedido.cliente.usuario', 'user'])->where('estado', 'por_verificar')->oldest()->get(),
            'hoy' => $hoy,
        ] + $this->resumenPorCobrar();
    }

    /**
     * Lo que falta cobrar, separado para que cuadre:
     * deuda real (ya entregado) + cobros por verificar + pedidos aún no entregados = total por cobrar.
     */
    private function resumenPorCobrar(): array
    {
        $pedidos = Pedido::whereIn('estado_pago', ['pendiente', 'parcial'])->where('estado', '!=', 'cancelado')->get();

        $entregados = $pedidos->where('estado', 'entregado');
        $porVerificar = round($entregados->sum(fn ($p) => $p->porVerificar()), 2);
        $deuda = round($entregados->sum(fn ($p) => $p->saldo()) - $porVerificar, 2);
        $enCurso = round($pedidos->where('estado', '!=', 'entregado')->sum(fn ($p) => $p->saldo()), 2);

        return [
            'deuda' => $deuda,
            'porVerificarTotal' => $porVerificar,
            'enCurso' => $enCurso,
            'totalPorCobrar' => round($deuda + $porVerificar + $enCurso, 2),
        ];
    }
};
?>

<div class="space-y-6">
    @if ($mensaje)
        <p class="rounded bg-green-100 px-3 py-2 text-green-700">{{ $mensaje }}</p>
    @endif
    @if ($error)
        <p class="rounded bg-red-100 px-3 py-2 text-red-700">{{ $error }}</p>
    @endif

    {{-- Resumen del día --}}
    <div class="grid grid-cols-4 gap-2 text-sm">
        @foreach (['efectivo' => 'Efectivo', 'yape' => 'Yape', 'plin' => 'Plin', 'transferencia' => 'Transferencia'] as $clave => $texto)
            <div class="rounded bg-white p-3 shadow">
                <div class="text-gray-500">{{ $texto }} hoy</div>
                <div class="text-lg font-semibold">S/ {{ number_format($hoy[$clave] ?? 0, 2) }}</div>
            </div>
        @endforeach
        <div class="col-span-4 rounded bg-white p-3 shadow">
            <div class="text-gray-500">Total cobrado hoy (verificado)</div>
            <div class="text-lg font-semibold">S/ {{ number_format($hoy->sum(), 2) }}</div>
        </div>
    </div>

    {{-- Por cobrar, desglosado: deuda + por verificar + en curso = total --}}
    <div class="rounded bg-white p-3 shadow text-sm">
        <div class="mb-2 font-semibold">Por cobrar</div>
        <div class="grid grid-cols-4 gap-2">
            <div>
                <div class="text-gray-500">Deuda de clientes</div>
                <div class="text-lg font-semibold text-red-700">S/ {{ number_format($deuda, 2) }}</div>
                <div class="text-xs text-gray-500">Pedidos ya entregados sin pagar o con pago a cuenta</div>
            </div>
            <div>
                <div class="text-gray-500">Por verificar</div>
                <div class="text-lg font-semibold text-amber-700">S/ {{ number_format($porVerificarTotal, 2) }}</div>
                <div class="text-xs text-gray-500">Cobros del repartidor que falta confirmar</div>
            </div>
            <div>
                <div class="text-gray-500">Pedidos en curso</div>
                <div class="text-lg font-semibold">S/ {{ number_format($enCurso, 2) }}</div>
                <div class="text-xs text-gray-500">Aún no entregados: se cobran al entregar</div>
            </div>
            <div class="border-l pl-2">
                <div class="text-gray-500">Total</div>
                <div class="text-lg font-semibold">S/ {{ number_format($totalPorCobrar, 2) }}</div>
            </div>
        </div>
    </div>

    {{-- Cobros que reportó el repartidor --}}
    <div>
        <h2 class="mb-2 text-lg font-bold">Cobros por verificar ({{ $porVerificar->count() }})</h2>
        <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded text-sm">
            <thead>
                <tr class="bg-gray-200">
                    <th class="p-2">Pedido</th>
                    <th class="p-2">Cobro</th>
                    <th class="p-2">Reportado por</th>
                    <th class="p-2">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($porVerificar as $pg)
                    <tr wire:key="porverificar-{{ $pg->id }}" class="border-b align-top">
                        <td class="p-2">#{{ $pg->pedido_id }} · {{ $pg->pedido->cliente->nombreMostrar() }}</td>
                        <td class="p-2">
                            <span class="font-semibold">S/ {{ number_format($pg->monto, 2) }}</span> {{ ucfirst($pg->metodo) }}
                            @if ($pg->captura)
                                <a href="{{ route('capturas.show', $pg) }}" target="_blank" class="ml-1 text-blue-700 underline">ver captura</a>
                            @endif
                            @if ($pg->observacion)
                                <div class="text-xs text-gray-500">{{ $pg->observacion }}</div>
                            @endif
                        </td>
                        <td class="p-2">{{ $pg->user->name }}<div class="text-xs text-gray-500">{{ $pg->created_at->format('d/m H:i') }}</div></td>
                        <td class="p-2">
                            <div class="flex flex-wrap gap-1">
                                @can('caja.verificar')
                                <button type="button" wire:click="verificar({{ $pg->id }})"
                                        class="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700">Verificar</button>
                                @endcan
                                <input type="text" wire:model="motivos.{{ $pg->id }}" placeholder="Motivo si rechazas"
                                       class="w-32 border rounded px-2 py-1 text-xs">
                                @can('caja.verificar')
                                <button type="button" wire:click="rechazar({{ $pg->id }})"
                                        wire:confirm="¿Rechazar este cobro? No contará para el saldo."
                                        class="rounded bg-red-600 px-2 py-1 text-xs text-white hover:bg-red-700">Rechazar</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-2 text-center text-gray-500">No hay cobros pendientes de verificar.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>

    {{-- Cuentas por cobrar --}}
    <div>
        <h2 class="mb-2 text-lg font-bold">Cuentas de pedidos</h2>
        <div class="mb-2 grid grid-cols-3 gap-2">
            <input type="text" wire:model.live.debounce.400ms="buscar" placeholder="Buscar por negocio, nombre, DNI o teléfono"
                   class="col-span-2 border rounded px-3 py-2 bg-white">
            <select wire:model.live="estado_pago" class="border rounded px-3 py-2 bg-white">
                <option value="debe">Con saldo pendiente (todos)</option>
                <option value="deuda">Deuda de clientes (ya entregados)</option>
                <option value="en_curso">Pedidos en curso (no entregados)</option>
                <option value="pendiente">Sin ningún pago</option>
                <option value="parcial">Pago parcial</option>
                <option value="pagado">Pagados</option>
                <option value="">Todos</option>
            </select>
        </div>

        <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded text-sm">
            <thead>
                <tr class="bg-gray-200">
                    <th class="p-2">Pedido</th>
                    <th class="p-2">Cliente</th>
                    <th class="p-2 text-right">Total</th>
                    <th class="p-2 text-right">Pagado</th>
                    <th class="p-2 text-right">Saldo</th>
                    <th class="p-2">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pedidos as $p)
                    @php $saldo = round($p->total - $p->pagado, 2); @endphp
                    <tr wire:key="cuenta-{{ $p->id }}" class="border-b align-top">
                        <td class="p-2">
                            #{{ $p->id }} <span class="text-xs text-gray-500">{{ str_replace('_', ' ', $p->estado) }}</span>
                            <div class="text-xs text-gray-700">{{ $p->cantidad }} x {{ $p->balon->descripcion() }}</div>
                            <div class="text-xs text-gray-500">{{ $p->numero_comprobante }}{{ $p->almacen ? ' · ' . $p->almacen->nombreCorto() : '' }}</div>
                        </td>
                        <td class="p-2">
                            <span class="font-medium">{{ $p->cliente->nombreMostrar() }}</span>
                            @if ($p->cliente->es_frecuente)
                                <span class="rounded bg-yellow-200 px-1 text-xs">Frecuente</span>
                            @endif
                            @if ($p->fecha_compromiso_pago)
                                <div class="text-xs {{ $p->fecha_compromiso_pago->isPast() && ! $p->fecha_compromiso_pago->isToday() ? 'font-semibold text-red-700' : 'text-gray-600' }}">
                                    Pagará el {{ $p->fecha_compromiso_pago->format('d/m/Y') }}
                                </div>
                            @endif
                            @if ($p->comentario)
                                <div class="text-xs italic text-gray-600">"{{ $p->comentario }}"</div>
                            @endif
                        </td>
                        <td class="p-2 text-right whitespace-nowrap">S/ {{ number_format($p->total, 2) }}</td>
                        <td class="p-2 text-right whitespace-nowrap">
                            S/ {{ number_format($p->pagado ?? 0, 2) }}
                            @if ($p->por_verificar > 0)
                                <div class="text-xs text-amber-700">+ S/ {{ number_format($p->por_verificar, 2) }} por verificar</div>
                            @endif
                        </td>
                        <td class="p-2 text-right whitespace-nowrap font-semibold {{ $saldo > 0 ? 'text-red-700' : 'text-green-700' }}">S/ {{ number_format($saldo, 2) }}</td>
                        <td class="p-2">
                            <div class="flex flex-wrap gap-1">
                                @can('caja.cobrar')
                                <button type="button" wire:click="$dispatch('cobrar-pedido', { id: {{ $p->id }} })"
                                        class="rounded bg-blue-600 px-2 py-1 text-xs text-white hover:bg-blue-700">{{ $saldo > 0 ? 'Cobrar' : 'Ver' }}</button>
                                @endcan
                                <a href="{{ route('comprobantes.show', $p) }}" target="_blank"
                                   class="rounded bg-gray-600 px-2 py-1 text-xs text-white hover:bg-gray-700">{{ ucfirst($p->tipo_comprobante) }}</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-2 text-center">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table></div>

        {{ $pedidos->links() }}
    </div>
</div>
