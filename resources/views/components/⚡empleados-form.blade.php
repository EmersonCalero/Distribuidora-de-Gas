<?php

use App\Models\Almacen;
use App\Models\Empleado;
use App\Models\Usuario;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Empleado $registro = null;   // null = crear; con registro = editar

    public $nombre = '';
    public $apellido = '';
    public $dni = '';
    public $telefono = '';
    public $direccion = '';
    public $email = '';
    public $turno = 'manana';
    public $cargo = '';
    public $almacen_id = '';     // sede donde trabaja
    public $hora_ingreso = '08:00';
    public $hora_salida = '16:00';
    public $activo = true;

    protected function rules(): array
    {
        $uid = $this->registro?->usuario_id;

        return [
            'nombre' => ['required', 'string', 'max:50'],
            'apellido' => ['required', 'string', 'max:50'],
            'dni' => ['required', 'digits:8', Rule::unique('usuarios', 'dni')->ignore($uid)],
            'telefono' => ['required', 'digits:9', Rule::unique('usuarios', 'telefono')->ignore($uid)],
            'direccion' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('usuarios', 'email')->ignore($uid)],
            'turno' => ['required', Rule::in(['manana', 'tarde', 'noche'])],
            'cargo' => ['required', 'string', 'max:100'],
            'almacen_id' => ['nullable', 'exists:almacenes,id'],
            'hora_ingreso' => ['required', 'date_format:H:i'],
            'hora_salida' => ['required', 'date_format:H:i'],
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
            'direccion.required' => 'La dirección es obligatoria.',
            'direccion.max' => 'La dirección admite como máximo 100 caracteres.',
            'email.email' => 'Escribe un correo válido.',
            'email.unique' => 'Ese correo electrónico ya está registrado.',
            'turno.in' => 'El turno debe ser mañana, tarde o noche.',
            'cargo.required' => 'El cargo es obligatorio.',
            'almacen_id.exists' => 'La sede elegida no existe.',
            'hora_ingreso.required' => 'La hora de ingreso es obligatoria.',
            'hora_ingreso.date_format' => 'Escribe la hora con formato HH:MM.',
            'hora_salida.required' => 'La hora de salida es obligatoria.',
            'hora_salida.date_format' => 'Escribe la hora con formato HH:MM.',
        ];
    }

    // Valida en tiempo real y recorta espacios de los textos
    public function updated($propiedad)
    {
        if (in_array($propiedad, ['nombre', 'apellido', 'direccion', 'cargo'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }
        $this->validateOnly($propiedad);
    }

    public function guardar()
    {
        Gate::authorize($this->registro ? 'empleados.editar' : 'empleados.crear');

        $datos = $this->validate();

        // Los campos opcionales vacíos se guardan como NULL
        foreach (['email', 'almacen_id'] as $campo) {
            if (blank($datos[$campo])) {
                $datos[$campo] = null;
            }
        }

        $persona = Arr::only($datos, ['nombre', 'apellido', 'dni', 'telefono', 'direccion', 'email']);
        $datosEmpleado = Arr::except($datos, ['nombre', 'apellido', 'dni', 'telefono', 'direccion', 'email']);

        // Persona y empleado se guardan juntos: si algo falla, no queda nada a medias
        DB::transaction(function () use ($persona, $datosEmpleado) {
            if ($this->registro) {
                $this->registro->usuario->update($persona);
                $this->registro->update($datosEmpleado);
            } else {
                $usuario = Usuario::create($persona);
                Empleado::create($datosEmpleado + ['usuario_id' => $usuario->id]);
            }
        });

        $this->cancelar();
        session()->flash('ok', 'Empleado guardado correctamente.');
        $this->dispatch('empleado-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    // Si se eliminó el registro que se estaba editando, se limpia el formulario
    #[On('empleado-eliminado')]
    public function registroEliminado($id)
    {
        if ($this->registro?->id == $id) {
            $this->cancelar();
        }
    }

    // La tabla pide editar un registro
    #[On('editar-empleado')]
    public function editar($id)
    {
        Gate::authorize('empleados.editar');

        $this->registro = Empleado::with('usuario')->findOrFail($id);
        $this->fill([
            'nombre' => $this->registro->usuario->nombre,
            'apellido' => $this->registro->usuario->apellido,
            'dni' => $this->registro->usuario->dni,
            'telefono' => $this->registro->usuario->telefono,
            'direccion' => $this->registro->usuario->direccion,
            'email' => $this->registro->usuario->email ?? '',
            'turno' => $this->registro->turno,
            'cargo' => $this->registro->cargo,
            'almacen_id' => $this->registro->almacen_id ?? '',
            'hora_ingreso' => substr($this->registro->hora_ingreso, 0, 5),
            'hora_salida' => substr($this->registro->hora_salida, 0, 5),
            'activo' => $this->registro->activo,
        ]);
        $this->resetValidation();
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if ($registro ? auth()->user()->can('empleados.editar') : auth()->user()->can('empleados.crear'))
    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $registro ? 'Editar empleado' : 'Nuevo empleado' }}</h2>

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
        <div class="col-span-2">
            <label for="direccion" class="block text-sm font-medium">Dirección</label>
            <input id="direccion" type="text" wire:model.blur="direccion" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('direccion') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="col-span-2">
            <label for="email" class="block text-sm font-medium">Correo (opcional)</label>
            <input id="email" type="email" wire:model.blur="email" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="turno" class="block text-sm font-medium">Turno</label>
            <select id="turno" wire:model.live="turno" class="w-full border rounded px-3 py-2">
                <option value="manana">Mañana</option>
                <option value="tarde">Tarde</option>
                <option value="noche">Noche</option>
            </select>
            @error('turno') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="cargo" class="block text-sm font-medium">Cargo</label>
            <input id="cargo" type="text" wire:model.blur="cargo" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('cargo') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="col-span-2">
            <label for="almacen_id" class="block text-sm font-medium">Sede donde trabaja</label>
            <select id="almacen_id" wire:model.live="almacen_id" class="w-full border rounded px-3 py-2">
                <option value="">Sin sede (atiende ambas)</option>
                @foreach (\App\Models\Almacen::orderBy('id')->get() as $s)
                    <option value="{{ $s->id }}">{{ $s->nombre }}</option>
                @endforeach
            </select>
            @error('almacen_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="hora_ingreso" class="block text-sm font-medium">Hora de ingreso</label>
            <input id="hora_ingreso" type="time" wire:model.blur="hora_ingreso" class="w-full border rounded px-3 py-2">
            @error('hora_ingreso') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="hora_salida" class="block text-sm font-medium">Hora de salida</label>
            <input id="hora_salida" type="time" wire:model.blur="hora_salida" class="w-full border rounded px-3 py-2">
            @error('hora_salida') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="activo"> Activo
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Guardar</button>
            <button type="button" wire:click="cancelar"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
    @else
        <p class="text-sm text-gray-500">No tienes permiso para registrar nuevos. Pulsa <strong>Editar</strong> en la lista para modificar uno.</p>
    @endif
</div>
