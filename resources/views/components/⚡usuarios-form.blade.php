<?php

use App\Models\Usuario;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?Usuario $registro = null;   // null = crear; con registro = editar

    public $nombre = '';
    public $apellido = '';
    public $dni = '';
    public $telefono = '';
    public $direccion = '';
    public $genero = '';
    public $fecha_nacimiento = '';
    public $email = '';

    protected function rules(): array
    {
        $id = $this->registro?->id;

        return [
            'nombre' => ['required', 'string', 'max:50'],
            'apellido' => ['required', 'string', 'max:50'],
            'dni' => ['required', 'digits:8', Rule::unique('usuarios', 'dni')->ignore($id)],
            'telefono' => ['required', 'digits:9', Rule::unique('usuarios', 'telefono')->ignore($id)],
            'direccion' => ['required', 'string', 'max:100'],
            'genero' => ['nullable', Rule::in(['M', 'F'])],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('usuarios', 'email')->ignore($id)],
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
            'fecha_nacimiento.date' => 'Escribe una fecha válida.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'email.email' => 'Escribe un correo válido.',
            'email.unique' => 'Ese correo electrónico ya está registrado.',
        ];
    }

    // Valida en tiempo real y recorta espacios de los textos
    public function updated($propiedad)
    {
        if (in_array($propiedad, ['nombre', 'apellido', 'direccion'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }
        $this->validateOnly($propiedad);
    }

    public function guardar()
    {
        Gate::authorize($this->registro ? 'usuarios.editar' : 'usuarios.crear');

        $datos = $this->validate();

        // Los campos opcionales vacíos se guardan como NULL
        foreach (['genero', 'fecha_nacimiento', 'email'] as $campo) {
            if (blank($datos[$campo])) {
                $datos[$campo] = null;
            }
        }

        if ($this->registro) {
            $this->registro->update($datos);
        } else {
            Usuario::create($datos);
        }

        $this->cancelar();
        session()->flash('ok', 'Usuario guardado correctamente.');
        $this->dispatch('usuario-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
    }

    // Si se eliminó el registro que se estaba editando, se limpia el formulario
    #[On('usuario-eliminado')]
    public function registroEliminado($id)
    {
        if ($this->registro?->id == $id) {
            $this->cancelar();
        }
    }

    // La tabla pide editar un registro
    #[On('editar-usuario')]
    public function editar($id)
    {
        Gate::authorize('usuarios.editar');

        $this->registro = Usuario::findOrFail($id);
        $this->fill([
            'nombre' => $this->registro->nombre,
            'apellido' => $this->registro->apellido,
            'dni' => $this->registro->dni,
            'telefono' => $this->registro->telefono,
            'direccion' => $this->registro->direccion,
            'genero' => $this->registro->genero ?? '',
            'fecha_nacimiento' => $this->registro->fecha_nacimiento?->format('Y-m-d') ?? '',
            'email' => $this->registro->email ?? '',
        ]);
        $this->resetValidation();
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if ($registro ? auth()->user()->can('usuarios.editar') : auth()->user()->can('usuarios.crear'))
    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $registro ? 'Editar usuario' : 'Nuevo usuario' }}</h2>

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
        <div>
            <label for="genero" class="block text-sm font-medium">Género (opcional)</label>
            <select id="genero" wire:model.live="genero" class="w-full border rounded px-3 py-2">
                <option value="">Sin indicar</option>
                <option value="M">Masculino</option>
                <option value="F">Femenino</option>
            </select>
            @error('genero') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="fecha_nacimiento" class="block text-sm font-medium">Fecha de nacimiento (opcional)</label>
            <input id="fecha_nacimiento" type="date" wire:model.blur="fecha_nacimiento" class="w-full border rounded px-3 py-2">
            @error('fecha_nacimiento') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="col-span-2">
            <label for="email" class="block text-sm font-medium">Correo (opcional)</label>
            <input id="email" type="email" wire:model.blur="email" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        </div>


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
