<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Almacen;
use App\Models\Balon;
use App\Models\Calle;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\StockBalon;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use App\Services\PedidoService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public ?Pedido $pedido = null;   // null = crear; con pedido = editar

    public $buscar_cliente = '';     // teléfono, DNI o nombre de quien llama
    public $cliente_id = '';
    public $empleado_id = '';
    public $balon_id = '';
    public $almacen_id = '';         // sede que despacha (se propone según la zona)
    public $cantidad = '1';
    public $direccion_entrega = '';
    public $tipo_comprobante = 'boleta';
    public $ruc_factura = '';
    public $razon_social_factura = '';
    public $usa_fise = false;
    public $codigo_vale_fise = '';
    public $dni_beneficiario_fise = '';
    public $comentario = '';

    // Registro rápido de un cliente nuevo mientras está al teléfono
    public $registrando = false;
    public $n_tipo = 'comercial';
    public $n_negocio = '';
    public $n_nombre = '';
    public $n_apellido = '';
    public $n_telefono = '';
    public $n_direccion = '';
    public $n_zona = '';
    public $n_ruc = '';
    public $n_dni = '';

    public function mount()
    {
        // Quien registra el pedido es, por defecto, la empleada que inició sesión
        $this->empleado_id = auth()->user()?->empleado_id ?? '';
    }

    protected function rules(): array
    {
        return [
            'cliente_id' => ['required', 'exists:clientes,id'],
            'empleado_id' => ['nullable', Rule::exists('empleados', 'id')->where('activo', true)],
            'balon_id' => ['required', 'exists:balones,id'],
            'almacen_id' => ['required', 'exists:almacenes,id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000'],
            'direccion_entrega' => ['required', 'string', 'max:255'],
            'tipo_comprobante' => ['required', Rule::in(['boleta', 'factura'])],
            'ruc_factura' => ['nullable', 'required_if:tipo_comprobante,factura', 'digits:11', 'regex:/^(10|15|17|20)\d{9}$/'],
            'razon_social_factura' => ['nullable', 'required_if:tipo_comprobante,factura', 'string', 'max:150'],
            'usa_fise' => ['boolean'],
            'codigo_vale_fise' => ['nullable', 'required_if:usa_fise,true', 'alpha_num', 'max:20'],
            'dni_beneficiario_fise' => ['nullable', 'required_if:usa_fise,true', 'digits:8'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'cliente_id.required' => 'Elige el cliente (si es nuevo, regístralo primero en Clientes).',
            'empleado_id.required' => 'Elige el empleado que registra el pedido.',
            'empleado_id.exists' => 'El empleado indicado no existe o está inactivo.',
            'balon_id.required' => 'Elige el balón.',
            'almacen_id.required' => 'Elige la sede que despacha el pedido (la zona del cliente no tiene sede asignada).',
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'El pedido debe tener al menos 1 balón.',
            'cantidad.max' => 'Un pedido no puede superar los 1000 balones.',
            'direccion_entrega.required' => 'Indica la dirección donde se entrega el balón.',
            'direccion_entrega.max' => 'La dirección admite como máximo 255 caracteres.',
            'ruc_factura.required_if' => 'Para la factura se necesita el RUC.',
            'ruc_factura.digits' => 'El RUC debe tener 11 dígitos.',
            'ruc_factura.regex' => 'El RUC debe empezar con 10, 15, 17 o 20.',
            'razon_social_factura.required_if' => 'Para la factura se necesita la razón social.',
            'razon_social_factura.max' => 'La razón social admite como máximo 150 caracteres.',
            'codigo_vale_fise.required_if' => 'Escribe el código del vale FISE.',
            'codigo_vale_fise.alpha_num' => 'El código del vale solo tiene letras y números.',
            'codigo_vale_fise.max' => 'El código del vale admite como máximo 20 caracteres.',
            'dni_beneficiario_fise.required_if' => 'Escribe el DNI del beneficiario del vale.',
            'dni_beneficiario_fise.digits' => 'El DNI debe tener 8 dígitos.',
            'comentario.max' => 'El comentario admite como máximo 500 caracteres.',
        ];
    }

    public function updated($propiedad)
    {
        if (in_array($propiedad, ['direccion_entrega', 'ruc_factura', 'razon_social_factura', 'codigo_vale_fise', 'dni_beneficiario_fise'])) {
            $this->$propiedad = trim((string) $this->$propiedad);
        }

        if ($propiedad !== 'buscar_cliente' && ! str_starts_with($propiedad, 'n_') && $propiedad !== 'registrando') {
            $this->validateOnly($propiedad);
        }
    }

    // Al elegir el cliente se proponen su dirección y, si tiene RUC, los datos de factura
    public function updatedClienteId($valor)
    {
        $cliente = $valor ? Cliente::with('usuario')->find($valor) : null;

        $this->direccion_entrega = $cliente?->direccion ?? '';

        // Se propone lo que este cliente suele pedir (su casa y su negocio se llevan por separado)
        if (! $this->pedido && ($habitual = $cliente?->pedidoHabitual())) {
            $this->balon_id = $habitual['balon_id'];
            $this->cantidad = (string) $habitual['cantidad'];
        }
        $this->almacen_id = Almacen::sedeParaZona($cliente?->zona)?->id ?? '';
        $this->ruc_factura = $cliente?->ruc ?? '';
        $this->razon_social_factura = $cliente?->ruc
            ? ($cliente->nombre_comercial ? $cliente->contacto() . ' - ' . $cliente->nombre_comercial : $cliente->contacto())
            : '';
        $this->dni_beneficiario_fise = $cliente?->usuario?->dni ?? '';
    }

    public function abrirRegistro()
    {
        Gate::authorize('clientes.crear');

        $this->reset(['n_tipo', 'n_negocio', 'n_nombre', 'n_apellido', 'n_telefono', 'n_direccion', 'n_zona', 'n_ruc', 'n_dni']);
        // Si buscó un número de teléfono y no lo encontró, se aprovecha
        if (preg_match('/^\d{9}$/', trim($this->buscar_cliente))) {
            $this->n_telefono = trim($this->buscar_cliente);
        }
        $this->registrando = true;
        $this->resetValidation();
    }

    // Crea el cliente con lo mínimo para entregar hoy; los demás datos se completan luego en Clientes
    public function registrarCliente()
    {
        Gate::authorize('clientes.crear');

        $comercial = $this->n_tipo === 'comercial';

        $d = $this->validate([
            'n_tipo' => ['required', Rule::in(['residencial', 'comercial'])],
            'n_negocio' => [Rule::requiredIf($comercial), 'nullable', 'string', 'max:150'],
            'n_nombre' => ['required', 'string', 'max:50'],
            'n_apellido' => [Rule::requiredIf(! $comercial), 'nullable', 'string', 'max:50'],
            'n_telefono' => ['required', 'digits:9', 'unique:usuarios,telefono'],
            'n_direccion' => ['required', 'string', 'max:255'],
            'n_zona' => ['required', 'string', 'max:100'],
            'n_ruc' => ['nullable', 'digits:11', 'regex:/^(10|15|17|20)\d{9}$/', 'unique:clientes,ruc'],
            'n_dni' => ['nullable', 'digits:8', 'unique:usuarios,dni'],
        ], [
            'n_negocio.required' => 'Escribe el nombre del negocio (por ejemplo, Pollería Capital).',
            'n_nombre.required' => $comercial ? 'Escribe el nombre de quien llama o del encargado.' : 'Escribe el nombre del cliente.',
            'n_apellido.required' => 'Escribe el apellido del cliente.',
            'n_telefono.required' => 'El teléfono es obligatorio.',
            'n_telefono.digits' => 'El teléfono debe tener 9 dígitos.',
            'n_telefono.unique' => 'Ese teléfono ya es de otro cliente: búscalo arriba.',
            'n_direccion.required' => 'La dirección es obligatoria.',
            'n_zona.required' => 'Elige la zona para saber qué sede lo atiende.',
            'n_ruc.digits' => 'El RUC debe tener 11 dígitos.',
            'n_ruc.regex' => 'El RUC debe empezar con 10, 15, 17 o 20.',
            'n_ruc.unique' => 'Ese RUC ya es de otro cliente: búscalo arriba.',
            'n_dni.digits' => 'El DNI debe tener 8 dígitos.',
            'n_dni.unique' => 'Ese DNI ya está registrado: búscalo arriba.',
        ]);

        Calle::aprender($d['n_direccion'], $d['n_zona']);

        $cliente = DB::transaction(function () use ($d, $comercial) {
            $persona = Usuario::create([
                'nombre' => trim($d['n_nombre']),
                'apellido' => trim((string) $d['n_apellido']),
                'dni' => $d['n_dni'] ?: null,
                'telefono' => $d['n_telefono'],
                'direccion' => trim($d['n_direccion']),
            ]);

            return Cliente::create([
                'usuario_id' => $persona->id,
                'tipo_cliente' => $comercial ? 'comercial' : 'residencial',
                'nombre_comercial' => $comercial ? trim($d['n_negocio']) : null,
                'ruc' => $comercial && $d['n_ruc'] ? $d['n_ruc'] : null,
                'zona' => trim($d['n_zona']),
                'direccion' => trim($d['n_direccion']),
                'notas' => 'Registrado al tomar un pedido: completar datos en Clientes.',
                'activo' => true,
            ]);
        });

        $this->registrando = false;
        $this->buscar_cliente = '';
        $this->cliente_id = $cliente->id;
        $this->updatedClienteId($cliente->id);
        session()->flash('ok', 'Cliente nuevo registrado: ya puedes completar el pedido.');
        $this->dispatch('cliente-guardado');
    }

    // Dirección de entrega distinta a la del cliente: la calle dice qué sede la atiende
    public function updatedDireccionEntrega($valor)
    {
        $zona = Calle::detectar($valor);
        if ($zona && ($sede = Almacen::sedeParaZona($zona))) {
            $this->almacen_id = $sede->id;
        }
    }

    // Registro rápido: al escribir la dirección se propone la zona
    public function updatedNDireccion($valor)
    {
        if ($zona = Calle::detectar($valor)) {
            $this->n_zona = $zona;
        }
    }

    public function updatedTipoComprobante($valor)
    {
        if ($valor === 'factura') {
            $this->usa_fise = false;   // el vale FISE es solo para boleta (uso doméstico)
        }
    }

    public function guardar(PedidoService $pedidos)
    {
        Gate::authorize($this->pedido ? 'pedidos.editar' : 'pedidos.crear');

        // Quien inició sesión es quien toma el pedido (recepcionista o dueño); nadie elige a otra persona
        if (! $this->pedido) {
            $this->empleado_id = auth()->user()->empleado_id ?? '';
        }

        $datos = $this->validate();
        $datos['empleado_id'] = $datos['empleado_id'] ?: null;
        $datos['registrado_por'] = auth()->id();

        try {
            if ($this->pedido) {
                $pedidos->actualizar($this->pedido, $datos);
            } else {
                $pedidos->crear($datos);
            }
        } catch (ReglaNegocioException $e) {
            $this->addError('cliente_id', $e->getMessage());   // RN-05, FISE, factura...
            return;
        }

        $this->cancelar();
        session()->flash('ok', 'Pedido guardado correctamente.');
        $this->dispatch('pedido-guardado');
    }

    public function cancelar()
    {
        $this->reset();
        $this->resetValidation();
        $this->mount();
    }

    #[On('editar-pedido')]
    public function editar($id)
    {
        Gate::authorize('pedidos.editar');

        $this->pedido = Pedido::findOrFail($id);
        $this->fill([
            'cliente_id' => $this->pedido->cliente_id,
            'empleado_id' => $this->pedido->empleado_id,
            'balon_id' => $this->pedido->balon_id,
            'almacen_id' => $this->pedido->almacen_id ?? '',
            'cantidad' => $this->pedido->cantidad,
            'direccion_entrega' => $this->pedido->direccion_entrega ?? '',
            'tipo_comprobante' => $this->pedido->tipo_comprobante,
            'ruc_factura' => $this->pedido->ruc_factura ?? '',
            'razon_social_factura' => $this->pedido->razon_social_factura ?? '',
            'usa_fise' => $this->pedido->usa_fise,
            'codigo_vale_fise' => $this->pedido->codigo_vale_fise ?? '',
            'dni_beneficiario_fise' => $this->pedido->dni_beneficiario_fise ?? '',
            'comentario' => $this->pedido->comentario ?? '',
        ]);
        $this->resetValidation();
    }

    public function with(): array
    {
        $clientes = Cliente::with('usuario')->where('activo', true);

        // Búsqueda rápida mientras la persona está al teléfono
        if ($this->buscar_cliente !== '') {
            $texto = '%' . $this->buscar_cliente . '%';
            $clientes->where(fn ($q) => $q->where('nombre_comercial', 'like', $texto)
                ->orWhereHas('usuario', fn ($u) => $u->where('telefono', 'like', $texto)
                    ->orWhere('dni', 'like', $texto)
                    ->orWhere('nombre', 'like', $texto)
                    ->orWhere('apellido', 'like', $texto)));
        }

        $cliente = $this->cliente_id ? Cliente::with('usuario')->withCount('pedidos')->find($this->cliente_id) : null;
        $balon = $this->balon_id ? Balon::find($this->balon_id) : null;

        $subtotal = $balon && is_numeric($this->cantidad) && $this->cantidad > 0
            ? round($this->cantidad * $balon->precio_venta, 2)
            : null;
        $descuento = $subtotal !== null && $this->usa_fise ? min(PedidoService::DESCUENTO_FISE, $subtotal) : 0;

        return [
            'clientes' => $clientes->get()->sortBy(fn ($c) => $c->nombreMostrar()),
            'zonas' => Almacen::orderBy('id')->get()->flatMap(fn ($a) => $a->listaZonas())->unique()->values(),
            'cliente' => $cliente,
            'habitual' => $cliente?->pedidoHabitual(),
            // Otras cuentas de la misma persona (su casa o su negocio)
            'otrasCuentas' => $cliente ? Cliente::where('usuario_id', $cliente->usuario_id)->whereKeyNot($cliente->id)->get() : collect(),
            // Deuda de pedidos anteriores (pagos a cuenta o "pago después")
            'deuda' => $cliente
                ? Pedido::where('cliente_id', $cliente->id)->where('estado', '!=', 'cancelado')
                    ->where('estado_pago', '!=', 'pagado')->get()->sum(fn ($p) => $p->saldo())
                : 0,
            'yoRegistro' => auth()->user()->empleado_id ? Empleado::with(['usuario', 'almacen'])->find(auth()->user()->empleado_id) : null,
            'sedes' => Almacen::orderBy('id')->get(),
            'zonaEntrega' => Calle::zonaDeDireccion($this->direccion_entrega),
            'zonaNueva' => $this->registrando ? Calle::zonaDeDireccion($this->n_direccion) : null,
            'sedeZona' => $cliente ? Almacen::sedeParaZona($cliente->zona) : null,
            'balones' => Balon::where('estado', 'activo')->orderBy('capacidad_kg')->orderBy('marca')->orderBy('tipo')->get(),
            'balon' => $balon,
            'disponibles' => $balon ? (int) StockBalon::where('balon_id', $balon->id)->sum('stock_llenos') : null,
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'fiseValido' => ! $balon || (float) $balon->capacidad_kg <= 10,
        ];
    }
};
?>

<div class="bg-white rounded-xl shadow p-5 md:ml-4">
    @if (session('ok'))
        <p class="mb-3 rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif

    @if ($pedido ? auth()->user()->can('pedidos.editar') : auth()->user()->can('pedidos.crear'))
    <form wire:submit="guardar" class="space-y-4">
        <h2 class="text-lg font-bold">{{ $pedido ? 'Editar pedido #' . $pedido->id : 'Nuevo pedido' }}</h2>

        {{-- Cliente: búsqueda por teléfono, DNI o nombre --}}
        <div>
            <label class="block text-sm font-medium">Cliente</label>
            @unless ($pedido)
                <input type="text" wire:model.live.debounce.400ms="buscar_cliente"
                       placeholder="Buscar por negocio, teléfono, DNI o nombre"
                       class="mb-2 w-full border rounded px-3 py-2">
            @endunless
            <select wire:model.live="cliente_id" class="w-full border rounded px-3 py-2" @disabled($pedido)>
                <option value="">{{ $clientes->isEmpty() ? 'Ningún cliente coincide' : 'Elige un cliente' }}</option>
                @foreach ($clientes as $c)
                    <option value="{{ $c->id }}">{{ $c->nombreMostrar() }}{{ $c->nombre_comercial ? ' (' . $c->contacto() . ')' : '' }} - {{ $c->usuario->telefono }}{{ $c->es_frecuente ? ' (frecuente)' : '' }}</option>
                @endforeach
            </select>
            @error('cliente_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            @if ($cliente)
                <div class="mt-2 rounded border px-3 py-2 text-sm {{ $cliente->es_frecuente ? 'bg-yellow-50 border-yellow-300' : 'bg-gray-50' }}">
                    @if ($cliente->es_frecuente)
                        <span class="rounded bg-yellow-200 px-2 text-xs font-semibold">Cliente frecuente</span>
                    @elseif ($cliente->pedidos_count === 0)
                        <span class="rounded bg-blue-100 px-2 text-xs font-semibold text-blue-800">Cliente nuevo</span>
                    @else
                        <span class="rounded bg-gray-200 px-2 text-xs">{{ $cliente->pedidos_count }} pedido(s) anteriores</span>
                    @endif
                    @if ($cliente->nombre_comercial)
                        <div class="mt-1 font-semibold">{{ $cliente->nombre_comercial }}</div>
                        <div class="text-gray-700">Encargado: {{ $cliente->contacto() }}</div>
                    @endif
                    <div class="mt-1 text-gray-700">{{ $cliente->direccion }} · {{ $cliente->zona }} · Tel. {{ $cliente->usuario->telefono }}</div>
                    @if ($habitual)
                        <div class="mt-1 text-green-800">
                            Suele pedir: {{ $habitual['cantidad'] }} x {{ \App\Models\Balon::find($habitual['balon_id'])?->descripcion() }}
                            ({{ $habitual['veces'] }} {{ $habitual['veces'] === 1 ? 'vez' : 'veces' }}); ya está puesto abajo.
                        </div>
                    @endif
                    @foreach ($otrasCuentas as $otra)
                        <div class="mt-1 text-xs text-blue-800">
                            También es cliente: {{ $otra->nombreMostrar() }} ({{ $otra->direccion }}).
                            <button type="button" wire:click="$set('cliente_id', {{ $otra->id }})" class="underline">Pedir para esa dirección</button>
                        </div>
                    @endforeach
                    @if ($cliente->notas)
                        <div class="text-xs text-gray-500">Nota: {{ $cliente->notas }}</div>
                    @endif
                    @if ($deuda > 0)
                        <div class="mt-1 font-semibold text-red-700">Debe S/ {{ number_format($deuda, 2) }} de pedidos anteriores</div>
                    @endif
                </div>
            @elseif (! $pedido && ! $registrando)
                @can('clientes.crear')
                <button type="button" wire:click="abrirRegistro"
                        class="mt-2 rounded bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700">+ Cliente nuevo (registro rápido)</button>
                @endcan
            @endif

            {{-- Registro rápido: lo mínimo para entregar hoy --}}
            @if ($registrando)
                <div class="mt-2 space-y-2 rounded border-2 border-blue-300 bg-blue-50 p-3 text-sm">
                    <div class="flex gap-4">
                        <label class="flex items-center gap-1"><input type="radio" wire:model.live="n_tipo" value="comercial"> Negocio</label>
                        <label class="flex items-center gap-1"><input type="radio" wire:model.live="n_tipo" value="residencial"> Casa</label>
                    </div>
                    @if ($n_tipo === 'comercial')
                        <div>
                            <input type="text" wire:model="n_negocio" placeholder="Nombre del negocio (Ej.: Pollería Capital)" class="w-full border rounded px-2 py-1">
                            @error('n_negocio') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <input type="text" wire:model="n_nombre" placeholder="{{ $n_tipo === 'comercial' ? 'Nombre de quien llama' : 'Nombre' }}" class="w-full border rounded px-2 py-1">
                            @error('n_nombre') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="text" wire:model="n_apellido" placeholder="Apellido{{ $n_tipo === 'comercial' ? ' (opcional)' : '' }}" class="w-full border rounded px-2 py-1">
                            @error('n_apellido') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="text" wire:model="n_telefono" maxlength="9" placeholder="Teléfono" class="w-full border rounded px-2 py-1">
                            @error('n_telefono') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <input type="text" wire:model.blur="n_direccion" placeholder="Dirección y referencia (Ej.: Jr. Vilcanota 122)" class="w-full border rounded px-2 py-1">
                        @error('n_direccion') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <select wire:model="n_zona" class="w-full border rounded px-2 py-1">
                            <option value="">Zona</option>
                            @foreach ($zonas as $z)
                                <option value="{{ $z }}">{{ $z }} ({{ \App\Models\Almacen::sedeParaZona($z)?->nombreCorto() }})</option>
                            @endforeach
                        </select>
                        @if ($zonaNueva)
                            <p class="text-xs text-green-700">Zona detectada por la calle.</p>
                        @elseif ($n_direccion)
                            <p class="text-xs text-amber-700">No se encontró la calle en el mapa: elige la zona; se recordará.</p>
                        @endif
                        @error('n_zona') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        @if ($n_tipo === 'comercial')
                            <div>
                                <input type="text" wire:model="n_ruc" maxlength="11" placeholder="RUC (opcional)" class="w-full border rounded px-2 py-1">
                                @error('n_ruc') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endif
                        <div>
                            <input type="text" wire:model="n_dni" maxlength="8" placeholder="DNI (opcional)" class="w-full border rounded px-2 py-1">
                            @error('n_dni') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" wire:click="registrarCliente" wire:loading.attr="disabled"
                                class="rounded bg-green-600 px-3 py-1 text-white hover:bg-green-700">Registrar y seguir con el pedido</button>
                        <button type="button" wire:click="$set('registrando', false)"
                                class="rounded bg-gray-400 px-3 py-1 text-white hover:bg-gray-500">Cancelar</button>
                    </div>
                </div>
            @endif
        </div>

        @unless ($pedido)
            <p class="text-xs text-gray-600">
                Lo registra: {{ auth()->user()->name }}
                ({{ $yoRegistro ? ($yoRegistro->almacen?->nombreCorto() ?? $yoRegistro->cargo) : 'Dueño' }}).
                Se avisa a los repartidores de la sede que atiende la zona del cliente.
            </p>
        @endunless

        <div class="grid grid-cols-3 gap-2">
            <div class="col-span-2">
                <label class="block text-sm font-medium">Balón</label>
                <select wire:model.live="balon_id" class="w-full border rounded px-3 py-2">
                    <option value="">Elige un balón</option>
                    @foreach ($balones as $b)
                        <option value="{{ $b->id }}">{{ rtrim(rtrim($b->capacidad_kg, '0'), '.') }} kg {{ $b->marca }} {{ ucfirst($b->tipo) }} - S/ {{ number_format($b->precio_venta, 2) }}</option>
                    @endforeach
                </select>
                @error('balon_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Cantidad</label>
                <input type="text" wire:model.blur="cantidad" class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
                @error('cantidad') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
        @if ($disponibles !== null)
            <p class="-mt-2 text-xs text-gray-600">Llenos en almacenes: {{ $disponibles }}</p>
            @if (is_numeric($cantidad) && $cantidad > $disponibles)
                <p class="text-xs text-amber-700">Hay menos balones llenos que los pedidos: se podrá registrar, pero no confirmar.</p>
            @endif
        @endif

        {{-- Sede: la que atiende la zona del cliente (la más cercana) --}}
        <div>
            <label class="block text-sm font-medium">Sede que despacha</label>
            <select wire:model.live="almacen_id" class="w-full border rounded px-3 py-2">
                <option value="">Elige la sede</option>
                @foreach ($sedes as $s)
                    <option value="{{ $s->id }}">{{ $s->nombre }}{{ $s->zonas ? ' (' . $s->zonas . ')' : '' }}</option>
                @endforeach
            </select>
            @error('almacen_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @if ($cliente && $sedeZona)
                <p class="mt-1 text-xs text-gray-600">La zona {{ $cliente->zona }} la atiende {{ $sedeZona->nombreCorto() }}.</p>
            @elseif ($cliente)
                <p class="mt-1 text-xs text-amber-700">La zona "{{ $cliente->zona }}" no está asignada a ninguna sede: elige una (o agrégala en Almacenes).</p>
            @endif
        </div>

        <div>
            <label class="block text-sm font-medium">Dirección de entrega</label>
            <input type="text" wire:model.blur="direccion_entrega" placeholder="Calle, número y referencia"
                   class="w-full border rounded px-3 py-2" x-on:blur="$el.value = $el.value.trim()">
            @error('direccion_entrega') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @if ($zonaEntrega)
                <p class="mt-1 text-xs text-gray-600">Esta dirección está en {{ $zonaEntrega }}{{ ($s = \App\Models\Almacen::sedeParaZona($zonaEntrega)) ? ': la despacha ' . $s->nombreCorto() : '' }}.</p>
            @endif
        </div>

        {{-- Comprobante: lo normal es boleta; factura solo si el cliente la pide --}}
        <div>
            <label class="block text-sm font-medium">Comprobante</label>
            <div class="flex gap-6 text-sm">
                <label class="flex items-center gap-2"><input type="radio" wire:model.live="tipo_comprobante" value="boleta"> Boleta</label>
                <label class="flex items-center gap-2"><input type="radio" wire:model.live="tipo_comprobante" value="factura"> Factura</label>
            </div>
        </div>
        @if ($tipo_comprobante === 'factura')
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-sm font-medium">RUC</label>
                    <input type="text" wire:model.blur="ruc_factura" maxlength="11" class="w-full border rounded px-3 py-2">
                    @error('ruc_factura') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium">Razón social</label>
                    <input type="text" wire:model.blur="razon_social_factura" class="w-full border rounded px-3 py-2">
                    @error('razon_social_factura') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        @endif

        {{-- Vale FISE: opcional, solo si el cliente lo usa --}}
        @if ($tipo_comprobante === 'boleta' && $fiseValido)
            <div class="rounded border px-3 py-2">
                <label class="flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" wire:model.live="usa_fise"> El cliente usará vale FISE (descuento S/ {{ number_format(\App\Services\PedidoService::DESCUENTO_FISE, 2) }})
                </label>
                @if ($usa_fise)
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium">Código del vale</label>
                            <input type="text" wire:model.blur="codigo_vale_fise" class="w-full border rounded px-3 py-2">
                            @error('codigo_vale_fise') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium">DNI del beneficiario</label>
                            <input type="text" wire:model.blur="dni_beneficiario_fise" maxlength="8" class="w-full border rounded px-3 py-2">
                            @error('dni_beneficiario_fise') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-gray-600">El repartidor debe pedir el vale y el DNI al entregar.</p>
                @endif
            </div>
        @elseif ($tipo_comprobante === 'boleta')
            <p class="text-xs text-gray-500">El vale FISE solo aplica a balones de hasta 10 kg.</p>
        @endif

        <div>
            <label class="block text-sm font-medium">Comentario (opcional)</label>
            <textarea rows="2" wire:model.blur="comentario" placeholder="Ej.: paga mañana, dejar con la vecina, llamar al llegar"
                      class="w-full border rounded px-3 py-2"></textarea>
            @error('comentario') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @if ($subtotal !== null)
            <div class="rounded bg-gray-50 px-3 py-2 text-sm">
                <div>Subtotal: S/ {{ number_format($subtotal, 2) }}</div>
                @if ($descuento > 0)
                    <div class="text-green-700">Vale FISE: - S/ {{ number_format($descuento, 2) }}</div>
                @endif
                <div class="font-semibold">Total a cobrar: S/ {{ number_format($subtotal - $descuento, 2) }}</div>
            </div>
        @endif

        <div class="flex gap-2">
            <button type="submit" wire:loading.attr="disabled" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Guardar</button>
            <button type="button" wire:click="cancelar"
                    class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">Cancelar</button>
        </div>
    </form>
    @else
        <p class="text-sm text-gray-500">No tienes permiso para registrar nuevos. Pulsa <strong>Editar</strong> en la lista para modificar uno.</p>
    @endif
</div>
