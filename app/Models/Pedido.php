<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $fillable = [
        'cliente_id', 'empleado_id', 'registrado_por', 'balon_id', 'almacen_id', 'ruta_id', 'direccion_entrega', 'cantidad', 'precio_unitario', 'total',
        'tipo_comprobante', 'numero_comprobante', 'ruc_factura', 'razon_social_factura',
        'usa_fise', 'codigo_vale_fise', 'dni_beneficiario_fise', 'descuento',
        'estado', 'estado_pago', 'fecha_compromiso_pago', 'comentario',
    ];

    // Datos de caja que sí pueden cambiar aunque el pedido ya esté entregado
    public const CAMPOS_CAJA = ['estado_pago', 'fecha_compromiso_pago', 'comentario', 'updated_at'];

    protected $casts = [
        'precio_unitario' => 'decimal:2', 'total' => 'decimal:2', 'descuento' => 'decimal:2',
        'usa_fise' => 'boolean', 'fecha_compromiso_pago' => 'date',
    ];

    protected static function booted(): void
    {
        // RN-09: el historial de pedidos no se elimina ni se modifica
        static::deleting(fn () => throw new \RuntimeException('RN-09: los pedidos no pueden eliminarse.'));

        static::updating(function (Pedido $pedido) {
            $soloCaja = array_diff(array_keys($pedido->getDirty()), self::CAMPOS_CAJA) === [];

            if (in_array($pedido->getOriginal('estado'), ['entregado', 'cancelado']) && ! $soloCaja) {
                throw new \RuntimeException('RN-09: un pedido cerrado no puede modificarse.');
            }
        });
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    // Cuenta que tomó el pedido (recepcionista o dueño)
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    // Nombre de quien tomó el pedido, para mostrar
    public function tomadoPor(): string
    {
        return $this->registradoPor?->name ?? $this->empleado?->usuario?->nombre ?? '-';
    }

    public function balon(): BelongsTo
    {
        return $this->belongsTo(Balon::class);
    }

    // Sede que despacha el pedido
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    public function rutaEntrega(): BelongsTo
    {
        return $this->belongsTo(RutaEntrega::class, 'ruta_id');
    }

    public function entrega(): HasOne
    {
        return $this->hasOne(Entrega::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    // Lo cobrado y ya verificado en caja
    public function pagado(): float
    {
        return (float) $this->pagos()->where('estado', 'verificado')->sum('monto');
    }

    // Lo que reportó el repartidor y aún falta verificar
    public function porVerificar(): float
    {
        return (float) $this->pagos()->where('estado', 'por_verificar')->sum('monto');
    }

    public function saldo(): float
    {
        return round((float) $this->total - $this->pagado(), 2);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }
}
