<?php

use App\Models\Cliente;
use App\Models\Usuario;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Cliente $cliente = null;   // null = crear; con cliente = editar

    // Datos de la persona
    public $nombre = '';
    public $apellido = '';
    public $dni = '';
    public $telefono = '';
    public $email = '';

    // Datos del cliente
    public $tipo_cliente = 'residencial';
    public $ruc = '';
    public $es_frecuente = false;
    public $zona = '';
    public $direccion = '';
    public $dia_compra_habitual = '';
    public $notas = '';
    public $activo = true;

    protected function rules(): array
    {
        $usuarioId = $this->cliente?->usuario_id;

        return [
            'nombre' => ['required', 'string', 'max:50'],
            'apellido' => ['required', 'string', 'max:50'],
            'dni' => ['required', 'digits:8', Rule::unique('usuarios', 'dni')->ignore($usuarioId)],
            'telefono' => ['required', 'digits:9', Rule::unique('usuarios', 'telefono')->ignore($usuarioId)],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('usuarios', 'email')->ignore($usuarioId)],
            'tipo_cliente' => ['required', Rule::in(['residencial', 'comercial', 'industrial'])],
            'ruc' => ['nullable', 'digits:11', Rule::unique('clientes', 'ruc')->ignore($this->cliente?->id)],
            'es_frecuente' => ['boolean'],
            'zona' => ['required', 'string', 'max:100'],
            'direccion' => ['required', 'string', 'max:255'],
            'dia_compra_habitual' => ['nullable', 'string', 'max:20'],
            'notas' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'apellido.required' => 'El apellido es obligatorio.',
            'dni.required' => 'El DNI es obligatorio.',
            'dni.digits' => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.unique' => 'Ya existe una persona registrada con ese DNI.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.digits' => 'El teléfono debe tener 9 dígitos.',
            'telefono.unique' => 'Ese teléfono ya pertenece a otra persona.',
            'email.email' => 'Escribe un correo válido.',
            'email.unique' => 'Ese correo electrónico ya está registrado.',
            'tipo_cliente.in' => 'El tipo de cliente debe ser residencial, comercial o industrial.',
            'ruc.digits' => 'El RUC debe tener exactamente 11 dígitos.',
            'ruc.unique' => 'Ese RUC ya está registrado en otro cliente.',
            'zona.required' => 'La zona es obligatoria.',
            'zona.max' => 'La zona admite como máximo 100 caracteres.',
            'direccion.required' => 'La dirección de entrega es obligatoria.',
            'direccion.max' => 'La dirección admite como máximo 255 caracteres.',
            'dia_compra_habitual.max' => 'El día admite como máximo 20 caracteres.',
        ];
    }

    // Valida en tiempo real y recorta espacios de los textos
    public function updated($propiedad)
    {
        if (in_array($propiedad, ['nombre', 'apellido', 'zona', 'direccion'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }
        $this->validateOnly($propiedad);
    }

    public function guardar()
    {
        Gate::authorize('gestionar-clientes');

        $datos = $this->validate();

        // Un cliente residencial no lleva RUC
        if ($datos['tipo_cliente'] === 'residencial') {
            $datos['ruc'] = null;
        }

        // Los campos opcionales vacíos se guardan como NULL
        foreach (['email', 'ruc', 'dia_compra_habitual', 'notas'] as $campo) {
            if (blank($datos[$campo])) {
                $datos[$campo] = null;
            }
        }

        $persona = Arr::only($datos, ['nombre', 'apellido', 'dni', 'telefono', 'email']);
        $persona['direccion'] = $datos['direccion'];
        $datosCliente = Arr::except($datos, ['nombre', 'apellido', 'dni', 'telefono', 'email']);

        // Persona y cliente se guardan juntos: si algo falla, no queda nada a medias
        DB::transaction(function () use ($persona, $datosCliente) {
            if ($this->cliente) {
                $this->cliente->usuario->update($persona);
                $this->cliente->update($datosCliente);
            } else {
                $usuario = Usuario::create($persona);
                Cliente::create($datosCliente + ['usuario_id' => $usuario->id]);
            }
        });

        $this->cancelar();
        session()->flash('ok', 'Cliente guardado correctamente.');
        $this->dispatch('cliente-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    // La tabla pide editar un cliente
    #[On('editar-cliente')]
    public function editar($id)
    {
        Gate::authorize('gestionar-clientes');

        $this->cliente = Cliente::with('usuario')->findOrFail($id);
        $this->fill([
            'nombre' => $this->cliente->usuario->nombre,
            'apellido' => $this->cliente->usuario->apellido,
            'dni' => $this->cliente->usuario->dni,
            'telefono' => $this->cliente->usuario->telefono,
            'email' => $this->cliente->usuario->email ?? '',
            'tipo_cliente' => $this->cliente->tipo_cliente,
            'ruc' => $this->cliente->ruc ?? '',
            'es_frecuente' => $this->cliente->es_frecuente,
            'zona' => $this->cliente->zona,
            'direccion' => $this->cliente->direccion,
            'dia_compra_habitual' => $this->cliente->dia_compra_habitual ?? '',
            'notas' => $this->cliente->notas ?? '',
            'activo' => $this->cliente->activo,
        ]);
        $this->resetValidation();
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $cliente ? 'Editar cliente' : 'Nuevo cliente' }}</h2>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="nombre" class="block text-sm font-medium">Nombre</label>
                <input id="nombre" type="text" wire:model.blur="nombre" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
                @error('nombre') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="apellido" class="block text-sm font-medium">Apellido</label>
                <input id="apellido" type="text" wire:model.blur="apellido" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
                @error('apellido') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="dni" class="block text-sm font-medium">DNI</label>
                <input id="dni" type="text" maxlength="8" wire:model.blur="dni" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
                @error('dni') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="telefono" class="block text-sm font-medium">Teléfono</label>
                <input id="telefono" type="text" maxlength="9" wire:model.blur="telefono" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
                @error('telefono') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="email" class="block text-sm font-medium">Correo (opcional)</label>
            <input id="email" type="email" wire:model.blur="email" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="tipo_cliente" class="block text-sm font-medium">Tipo de cliente</label>
            <select id="tipo_cliente" wire:model.live="tipo_cliente" class="w-full border rounded px-3 py-2">
                <option value="residencial">Residencial</option>
                <option value="comercial">Comercial</option>
                <option value="industrial">Industrial</option>
            </select>
            @error('tipo_cliente') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- El RUC solo aparece si el cliente no es residencial --}}
        @if ($tipo_cliente !== 'residencial')
            <div>
                <label for="ruc" class="block text-sm font-medium">RUC (opcional)</label>
                <input id="ruc" type="text" maxlength="11" wire:model.blur="ruc" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
                @error('ruc') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endif

        <div>
            <label for="zona" class="block text-sm font-medium">Zona</label>
            <input id="zona" type="text" list="zonas-lista" wire:model.blur="zona" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            <datalist id="zonas-lista">
                @foreach (\App\Models\Cliente::query()->distinct()->orderBy('zona')->pluck('zona') as $z)
                    <option value="{{ $z }}"></option>
                @endforeach
            </datalist>
            @error('zona') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="direccion" class="block text-sm font-medium">Dirección de entrega</label>
            <input id="direccion" type="text" wire:model.blur="direccion" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('direccion') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="dia" class="block text-sm font-medium">Día de compra habitual (opcional)</label>
            <select id="dia" wire:model.live="dia_compra_habitual" class="w-full border rounded px-3 py-2">
                <option value="">Sin día fijo</option>
                @foreach (['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'] as $dia)
                    <option value="{{ $dia }}">{{ $dia }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="notas" class="block text-sm font-medium">Notas (opcional)</label>
            <textarea id="notas" rows="2" wire:model.blur="notas" class="w-full border rounded px-3 py-2"></textarea>
        </div>

        <div class="flex gap-6">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model.live="es_frecuente"> Cliente frecuente
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model.live="activo"> Activo
            </label>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Guardar</button>
            <button type="button" wire:click="cancelar"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
</div>