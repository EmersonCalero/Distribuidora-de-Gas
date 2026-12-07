<?php

use App\Models\Cliente;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public $buscar = '';

    #[Url(as: 'tipo', except: '')]
    public $tipo = '';

    #[Url(as: 'frecuente', except: '')]
    public $frecuente = '';

    #[Url(as: 'zona', except: '')]
    public $zona = '';

    // Al cambiar la búsqueda o un filtro, vuelve a la página 1
    public function updating($propiedad)
    {
        if (in_array($propiedad, ['buscar', 'tipo', 'frecuente', 'zona'])) {
            $this->resetPage();
        }
    }

    // Cuando el formulario guarda, la tabla se vuelve a dibujar
    #[On('cliente-guardado')]
    public function refrescar()
    {
    }

    public function with(): array
    {
        $consulta = Cliente::query()->with('usuario')->withCount('pedidos');

        // El OR va agrupado para que no rompa los demás filtros
        if ($this->buscar) {
            $consulta->where(function ($q) {
                $q->where('zona', 'like', '%' . $this->buscar . '%')
                  ->orWhere('nombre_comercial', 'like', '%' . $this->buscar . '%')
                  ->orWhereHas('usuario', function ($u) {
                      $u->where('nombre', 'like', '%' . $this->buscar . '%')
                        ->orWhere('apellido', 'like', '%' . $this->buscar . '%')
                        ->orWhere('dni', 'like', '%' . $this->buscar . '%');
                  });
            });
        }

        if ($this->tipo) {
            $consulta->where('tipo_cliente', $this->tipo);
        }

        if ($this->frecuente !== '') {
            $consulta->where('es_frecuente', (bool) $this->frecuente);
        }

        if ($this->zona) {
            $consulta->where('zona', $this->zona);
        }

        return [
            'clientes' => $consulta->latest('id')->paginate(10),
            'zonas' => Cliente::query()->distinct()->orderBy('zona')->pluck('zona'),
        ];
    }

    public $mensaje = '';
    public $error = '';

    // Elimina un cliente solo si nunca hizo pedidos (RN-09: el historial no se borra)
    public function eliminar($id)
    {
        Gate::authorize('clientes.eliminar');

        $this->reset(['mensaje', 'error']);

        $cliente = Cliente::with('usuario')->withCount('pedidos')->findOrFail($id);

        if ($cliente->pedidos_count > 0) {
            $this->error = 'No se puede eliminar: el cliente tiene ' . $cliente->pedidos_count
                . ' pedido(s) y el historial se conserva. Si ya no compra, márcalo como inactivo desde Editar.';
            return;
        }

        $usuario = $cliente->usuario;

        \Illuminate\Support\Facades\DB::transaction(function () use ($cliente, $usuario) {
            $cliente->delete();

            // La persona se borra solo si no es empleado ni tiene otra cuenta (casa o negocio)
            if ($usuario && ! $usuario->empleado()->exists() && ! $usuario->clientes()->exists()) {
                $usuario->delete();
            }
        });

        $this->mensaje = 'Cliente eliminado correctamente.';
        $this->dispatch('cliente-eliminado', id: $id);
    }
};
?>

<div class="space-y-4">
    <div class="grid grid-cols-2 gap-2">
        <input type="text" wire:model.live.debounce.400ms="buscar"
               placeholder="Buscar por nombre, DNI o zona"
               class="col-span-2 border rounded px-3 py-2 bg-white">

        <select wire:model.live="tipo" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos los tipos</option>
            <option value="residencial">Residencial</option>
            <option value="comercial">Comercial</option>
            <option value="industrial">Industrial</option>
        </select>

        <select wire:model.live="frecuente" class="border rounded px-3 py-2 bg-white">
            <option value="">Frecuentes y no frecuentes</option>
            <option value="1">Solo frecuentes</option>
            <option value="0">Solo no frecuentes</option>
        </select>

        <select wire:model.live="zona" class="col-span-2 border rounded px-3 py-2 bg-white">
            <option value="">Todas las zonas</option>
            @foreach ($zonas as $z)
                <option value="{{ $z }}">{{ $z }}</option>
            @endforeach
        </select>
    </div>

    @if ($mensaje)
        <p class="rounded bg-green-100 px-3 py-2 text-green-700">{{ $mensaje }}</p>
    @endif
    @if ($error)
        <p class="rounded bg-red-100 px-3 py-2 text-red-700">{{ $error }}</p>
    @endif

    <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Cliente</th>
                <th class="p-2">Tipo</th>
                <th class="p-2">Zona</th>
                <th class="p-2">Pedidos</th>
                <th class="p-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($clientes as $cliente)
                <tr wire:key="cliente-{{ $cliente->id }}" class="border-b {{ $cliente->activo ? '' : 'opacity-50' }}">
                    <td class="p-2">
                        <span class="font-medium">{{ $cliente->nombreMostrar() }}</span>
                        @if ($cliente->es_frecuente)
                            <span class="ml-1 rounded bg-yellow-200 px-2 text-xs">Frecuente</span>
                        @endif
                        @if ($cliente->nombre_comercial)
                            <div class="text-xs text-gray-600">Encargado: {{ $cliente->contacto() }}</div>
                        @endif
                        <div class="text-xs text-gray-500">{{ $cliente->usuario->dni ? 'DNI ' . $cliente->usuario->dni . ' · ' : '' }}Tel. {{ $cliente->usuario->telefono }}</div>
                        <div class="text-xs text-gray-500">{{ $cliente->direccion }}</div>
                    </td>
                    <td class="p-2 capitalize">{{ $cliente->tipo_cliente }}</td>
                    <td class="p-2">{{ $cliente->zona }}</td>
                    <td class="p-2">{{ $cliente->pedidos_count }}</td>
                    <td class="p-2">
                        @can('clientes.historial')
                        <button type="button"
                                wire:click="$dispatch('ver-historial', { id: {{ $cliente->id }} })"
                                class="rounded bg-gray-600 px-3 py-1 text-sm text-white hover:bg-gray-700">
                            Historial
                        </button>
                        @endcan
                        @can('clientes.crear')
                        <button type="button"
                                wire:click="$dispatch('otra-cuenta-cliente', { id: {{ $cliente->id }} })"
                                title="Registrar la casa o el negocio de esta misma persona"
                                class="rounded bg-teal-600 px-3 py-1 text-sm text-white hover:bg-teal-700">
                            {{ $cliente->tipo_cliente === 'residencial' ? '+ Negocio' : '+ Casa' }}
                        </button>
                        @endcan
                        @can('clientes.editar')
                        <button type="button"
                                wire:click="$dispatch('editar-cliente', { id: {{ $cliente->id }} })"
                                class="rounded bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700">
                            Editar
                        </button>
                        @endcan
                        @can('clientes.eliminar')
                        <button type="button"
                                wire:click="eliminar({{ $cliente->id }})"
                                wire:confirm="¿Eliminar a este cliente? Esta acción no se puede deshacer."
                                class="rounded bg-red-600 px-3 py-1 text-sm text-white hover:bg-red-700">
                            Eliminar
                        </button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-2 text-center">Sin datos.</td>
                </tr>
            @endforelse
        </tbody>
    </table></div>

    {{ $clientes->links() }}
</div>