<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roles vendedora y repartidor, caja con pagos parciales, boleta/factura, vale FISE,
 * línea del balón (standard/premium) y sugerencia de ruta del repartidor.
 */
return new class extends Migration
{
    public function up(): void
    {
        // La cuenta de login del repartidor se vincula con su ficha de empleado (para ver solo sus rutas)
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('empleado_id')->nullable()->after('rol')
                ->constrained('empleados')->cascadeOnUpdate()->nullOnDelete();
        });

        // Línea del balón: standard o premium
        Schema::table('balones', function (Blueprint $table) {
            $table->enum('tipo', ['standard', 'premium'])->default('standard')->after('marca');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('direccion_entrega', 255)->nullable()->after('ruta_id');
            $table->enum('tipo_comprobante', ['boleta', 'factura'])->default('boleta')->after('total');
            $table->string('numero_comprobante', 20)->nullable()->unique()->after('tipo_comprobante');
            $table->char('ruc_factura', 11)->nullable()->after('numero_comprobante');
            $table->string('razon_social_factura', 150)->nullable()->after('ruc_factura');
            $table->boolean('usa_fise')->default(false)->after('razon_social_factura');
            $table->string('codigo_vale_fise', 20)->nullable()->after('usa_fise');
            $table->char('dni_beneficiario_fise', 8)->nullable()->after('codigo_vale_fise');
            $table->decimal('descuento', 10, 2)->default(0)->after('dni_beneficiario_fise');
            $table->enum('estado_pago', ['pendiente', 'parcial', 'pagado'])->default('pendiente')->after('estado');
            $table->date('fecha_compromiso_pago')->nullable()->after('estado_pago');
            $table->text('comentario')->nullable()->after('fecha_compromiso_pago');
            $table->index('estado_pago');
        });

        // Caja: cada cobro de un pedido (pagos parciales, a cuenta, por Yape, etc.)
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('monto', 10, 2);
            $table->enum('metodo', ['efectivo', 'yape', 'plin', 'transferencia']);
            $table->string('captura', 255)->nullable();
            $table->enum('estado', ['por_verificar', 'verificado', 'rechazado'])->default('verificado');
            $table->foreignId('verificado_por')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('observacion', 255)->nullable();
            $table->timestamps();
            $table->index('estado');
            $table->index('created_at');
        });

        // El repartidor conoce las calles: puede sugerir el orden de la ruta
        Schema::table('rutas_entrega', function (Blueprint $table) {
            $table->text('ruta_sugerida')->nullable()->after('ubicaciones_incluidas');
            $table->foreignId('sugerida_por')->nullable()->after('ruta_sugerida')
                ->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('sugerida_en')->nullable()->after('sugerida_por');
        });
    }

    public function down(): void
    {
        Schema::table('rutas_entrega', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sugerida_por');
            $table->dropColumn(['ruta_sugerida', 'sugerida_en']);
        });

        Schema::dropIfExists('pagos');

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropIndex(['estado_pago']);
            $table->dropUnique(['numero_comprobante']);
            $table->dropColumn([
                'direccion_entrega', 'tipo_comprobante', 'numero_comprobante', 'ruc_factura',
                'razon_social_factura', 'usa_fise', 'codigo_vale_fise', 'dni_beneficiario_fise',
                'descuento', 'estado_pago', 'fecha_compromiso_pago', 'comentario',
            ]);
        });

        Schema::table('balones', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empleado_id');
        });
    }
};
