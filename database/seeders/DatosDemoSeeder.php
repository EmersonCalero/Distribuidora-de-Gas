<?php

namespace Database\Seeders;

use App\Models\Almacen;
use App\Models\Balon;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Usuario;
use App\Models\Vehiculo;
use App\Services\CompraService;
use App\Services\PedidoService;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class DatosDemoSeeder extends Seeder
{
    public function run(PedidoService $pedidos, CompraService $compras, StockService $stock): void
    {
        // No es repetible: si ya hay pedidos, no vuelve a sembrar
        if (Pedido::exists()) {
            $this->command->info('Ya hay pedidos: no se vuelve a sembrar.');
            return;
        }

        $faker = fake('es_PE');
        $admin = User::firstOrFail();
        $zonas = ['Centro', 'Norte', 'Sur'];

        // 1. Treinta personas: 25 clientes y 5 empleados
        for ($i = 1; $i <= 30; $i++) {
            $n = str_pad((string) (100 + $i), 8, '0', STR_PAD_LEFT);

            $persona = Usuario::firstOrCreate(['dni' => $n], [
                'nombre' => $faker->firstName(),
                'apellido' => $faker->lastName(),
                'telefono' => '9' . $n,
                'direccion' => $faker->streetAddress(),
                'genero' => $faker->randomElement(['M', 'F']),
                'fecha_nacimiento' => $faker->dateTimeBetween('-60 years', '-20 years')->format('Y-m-d'),
                'email' => 'persona' . $i . '@ejemplo.test',
            ]);

            if ($i <= 25) {
                Cliente::firstOrCreate(['usuario_id' => $persona->id], [
                    'tipo_cliente' => $faker->randomElement(['residencial', 'residencial', 'comercial', 'industrial']),
                    'es_frecuente' => $i <= 8,
                    'zona' => $zonas[$i % 3],
                    'direccion' => $persona->direccion,
                    'dia_compra_habitual' => $faker->randomElement(['Lunes', 'Miércoles', 'Viernes', null]),
                ]);
            } else {
                Empleado::firstOrCreate(['usuario_id' => $persona->id], [
                    'turno' => 'manana',
                    'cargo' => $i === 26 ? 'Vendedor' : 'Repartidor',
                    'hora_ingreso' => '08:00',
                    'hora_salida' => '16:00',
                ]);
            }
        }

        // 2. Vehículos, proveedores, almacenes y balones
        foreach ([['ABC-124', 40], ['ABC-125', 60], ['ABC-126', 80]] as [$placa, $capacidad]) {
            Vehiculo::firstOrCreate(['placa' => $placa], [
                'marca' => 'Hyundai', 'modelo' => 'H100', 'capacidad_balones' => $capacidad,
            ]);
        }

        foreach ([1, 2] as $k) {
            Proveedor::firstOrCreate(['ruc' => '2000000010' . $k], [
                'razon_social' => 'Proveedor Demo ' . $k . ' SAC',
                'telefono' => '90000020' . $k,
                'direccion' => 'Parque Industrial ' . $k,
            ]);
        }

        $almacenes = collect(['Almacén Central', 'Almacén Norte'])->map(
            fn ($nombre) => Almacen::firstOrCreate(['nombre' => $nombre], ['direccion' => 'Jr. Demo 1', 'capacidad' => 1000])
        );

        foreach ([['B05', 5, 30], ['B45', 45, 180]] as [$codigo, $kg, $precio]) {
            Balon::firstOrCreate(['codigo' => $codigo], [
                'marca' => 'Marca Ejemplo', 'capacidad_kg' => $kg, 'precio_venta' => $precio,
            ]);
        }

        $balones = Balon::where('estado', 'activo')->get();
        $proveedor = Proveedor::first();

        // 3. Stock inicial por compras reales
        foreach ($almacenes as $almacen) {
            foreach ($balones as $balon) {
                $compras->registrar([
                    'proveedor_id' => $proveedor->id,
                    'balon_id' => $balon->id,
                    'almacen_id' => $almacen->id,
                    'cantidad' => 100,
                    'precio_unitario' => round($balon->precio_venta * 0.7, 2),
                    'user_id' => $admin->id,
                ]);
            }
        }

        // 4. Balones en mantenimiento y en mal estado
        foreach (['mantenimiento' => 3, 'mal_estado' => 1] as $hacia => $cantidad) {
            $stock->cambiarEstado([
                'balon_id' => $balones->first()->id,
                'almacen_id' => $almacenes->first()->id,
                'user_id' => $admin->id,
                'desde' => 'lleno',
                'hacia' => $hacia,
                'cantidad' => $cantidad,
                'observacion' => 'Dato de ejemplo',
            ]);
        }

        // 5. Historial previo de un cliente frecuente
        $vendedor = Empleado::first();
        $frecuente = Cliente::where('es_frecuente', true)->first();

        foreach ([150, 120, 90, 60, 30] as $dias) {
            $balon = $balones->random();
            $historico = Pedido::create([
                'cliente_id' => $frecuente->id,
                'empleado_id' => $vendedor->id,
                'balon_id' => $balon->id,
                'cantidad' => 2,
                'precio_unitario' => $balon->precio_venta,
                'total' => 2 * $balon->precio_venta,
                'estado' => 'entregado',
            ]);

            Pedido::whereKey($historico->id)->update([
                'created_at' => now()->subDays($dias),
                'updated_at' => now()->subDays($dias),
            ]);
        }

        // 6. Treinta pedidos: 20 confirmados, 4 cancelados y 6 pendientes
        $clientes = Cliente::where('activo', true)->get();

        for ($k = 1; $k <= 30; $k++) {
            $pedido = $pedidos->crear([
                'cliente_id' => $clientes->random()->id,
                'empleado_id' => $vendedor->id,
                'balon_id' => $balones->random()->id,
                'cantidad' => rand(1, 3),
            ]);

            if ($k <= 20) {
                $pedidos->confirmar($pedido, $almacenes->first()->id, $admin->id);
            } elseif ($k <= 24) {
                $pedidos->cancelar($pedido);
            }
        }
    }
}
