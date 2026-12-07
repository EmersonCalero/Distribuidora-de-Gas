<?php

use App\Models\Usuario;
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

    // Todos / solo empleados / solo clientes
    #[Url(as: 'tipo', except: '')]
    public $tipo = '';

    public $mensaje = '';
    public $error = '';

    // Al cambiar la búsqueda, vuelve a la página 1
    public function updating($propiedad)
    {
        if (in_array($propiedad, ['buscar', 'tipo'])) {
            $this->resetPage();
        }
    }

    // Cuando el formulario guarda, la tabla se vuelve a dibujar
    #[On('usuario-guardado')]
    public function refrescar()
    {
    }

    public function with(): array
    {
        // Primero los empleados, después los clientes; cada grupo por apellido
        $consulta = Usuario::with(['empleado.almacen', 'clientes'])
            ->orderByDesc(\App\Models\Empleado::selectRaw('count(*)')->whereColumn('empleados.usuario_id', 'usuarios.id'))
            ->orderBy('apellido')->orderBy('nombre');

        if ($this->tipo === 'empleados') {
            $consulta->has('empleado');
        } elseif ($this->tipo === 'clientes') {
            $consulta->has('clientes');
        }

        // El OR va agrupado para no romper otros filtros
        if ($this->buscar) {
            $consulta->where(function ($q) {
                $q->where('nombre', 'like', '%' . $this->buscar . '%')
                  ->orWhere('apellido', 'like', '%' . $this->buscar . '%')
                  ->orWhere('dni', 'like', '%' . $this->buscar . '%');
            });
        }

        return [
            'registros' => $consulta->paginate(10),
            'totales' => [
                'todos' => Usuario::count(),
                'empleados' => Usuario::has('empleado')->count(),
                'clientes' => Usuario::has('clientes')->count(),
            ],
        ];
    }

    public function eliminar($id)
    {
        Gate::authorize('usuarios.eliminar');

        $this->reset(['mensaje', 'error']);

        $registro = Usuario::findOrFail($id);

        try {
            $registro->delete();
        } catch (\Illuminate\Database\QueryException) {
            $this->error = 'No se puede eliminar: tiene registros relacionados (pedidos, compras, rutas u otros).';
            return;
        } catch (\RuntimeException $e) {
            $this->error = $e->getMessage();
            return;
        }

        $this->mensaje = 'Eliminado correctamente.';
        $this->dispatch('usuario-eliminado', id: $id);
    }
};
?>

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
        <input type="text" wire:model.live.debounce.400ms="buscar"
               placeholder="Buscar por nombre, apellido o DNI"
               class="w-full border rounded px-3 py-2 bg-white sm:col-span-2">
        <select wire:model.live="tipo" class="w-full border rounded px-3 py-2 bg-white">
            <option value="">Todos ({{ $totales['todos'] }})</option>
            <option value="empleados">Empleados ({{ $totales['empleados'] }})</option>
            <option value="clientes">Clientes ({{ $totales['clientes'] }})</option>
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
                <th class="p-2">Persona</th>
                <th class="p-2">En la empresa</th>
                <th class="p-2">Teléfono</th>
                <th class="p-2">Correo</th>
                <th class="p-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registros as $r)
                <tr wire:key="usuario-{{ $r->id }}" class="border-b">
                    <td class="p-2">{{ $r->apellido }}, {{ $r->nombre }}<div class="text-xs text-gray-500">DNI {{ $r->dni ?? '—' }}</div></td>
                    <td class="p-2 text-xs">
                        @if ($r->empleado)
                            <span class="rounded bg-gray-800 px-2 text-white">{{ $r->empleado->cargo }}</span>
                            <div class="mt-1 text-gray-500">{{ $r->empleado->almacen?->nombreCorto() ?? 'Ambas sedes' }}{{ $r->empleado->activo ? '' : ' · inactivo' }}</div>
                        @endif
                        @foreach ($r->clientes as $c)
                            <span class="rounded bg-sky-100 px-2 text-sky-800">Cliente {{ $c->tipo_cliente === 'comercial' ? 'comercial' : 'de casa' }}</span>
                            @if ($c->nombre_comercial)
                                <div class="mt-1 text-gray-500">{{ $c->nombre_comercial }}</div>
                            @endif
                        @endforeach
                        @if (! $r->empleado && $r->clientes->isEmpty())
                            <span class="text-gray-400">Sin registrar como empleado ni cliente</span>
                        @endif
                    </td>
                    <td class="p-2">{{ $r->telefono }}</td>
                    <td class="p-2">{{ $r->email ?? '—' }}</td>
                    <td class="p-2">
                        @can('usuarios.editar')
                        <button type="button"
                                wire:click="$dispatch('editar-usuario', { id: {{ $r->id }} })"
                                class="rounded bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700">
                            Editar
                        </button>
                        @endcan
                        @can('usuarios.eliminar')
                        <button type="button"
                                wire:click="eliminar({{ $r->id }})"
                                wire:confirm="¿Eliminar este registro? Esta acción no se puede deshacer."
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

    {{ $registros->links() }}
</div>
