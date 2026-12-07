# Distribuidora de Gas - Quillabamba

Sistema web para una distribuidora de balones de gas con dos almacenes en Quillabamba (Cusco): pedidos por teléfono,
caja (efectivo, Yape/Plin, vale FISE), rutas de reparto en moto, entregas desde el celular del repartidor,
stock por almacén con kardex, compras a proveedores y una API REST.

Proyecto final del curso **SIS047 Desarrollo de Software I**, Universidad Andina del Cusco, Campus Quillabamba.
Docente: Mgtr. Redy Demetrio Delgado Sequeiros.

**Integrantes:** Emerson Humberto Calero Ttito, Jefferson Santos Estrada Quispe y Aurelio Flores Lopez.

## Tecnologías

- PHP 8.3 o superior, Laravel 13 y Livewire 4
- MySQL (XAMPP) y Tailwind CSS 4 con Vite
- Node.js 20 o superior y Composer

## Instalación

1. Clonar el repositorio y entrar a la carpeta:
   ```bash
   git clone -b livewire https://github.com/EmersonCalero/Distribuidora-de-Gas.git distribuidora-gas
   cd distribuidora-gas
   ```
2. Instalar dependencias:
   ```bash
   composer install
   npm install
   ```
3. Crear el archivo de entorno y la llave de la app:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. En phpMyAdmin crear la base `db_distribuidoras_gas` (utf8mb4) y en `.env` poner:
   ```env
   APP_LOCALE=es
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_distribuidoras_gas
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Crear las tablas y las cuentas de prueba:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
6. Importar `Datos_prueba_distribuidora_gas.sql` en phpMyAdmin (balones, almacenes, calles, clientes, empleados,
   motos, pedidos y stock de ejemplo; los datos personales son ficticios).
7. Compilar los estilos y levantar el servidor:
   ```bash
   npm run build
   php artisan serve
   ```
   Abrir `http://localhost:8000`.

### Cuentas de prueba

`php artisan db:seed` crea una cuenta por rol: `admin@distribuidora.test`, `almacenero@distribuidora.test`,
`vendedora@distribuidora.test` y `repartidor@distribuidora.test`. Las contraseñas de prueba están en
`database/seeders`; **cámbialas antes de usar el sistema**:

```bash
php artisan tinker
>>> $u = App\Models\User::where('email', 'admin@distribuidora.test')->first();
>>> $u->update(['email' => 'nuevo@correo.pe', 'password' => 'NuevaClave']);
```

Las contraseñas reales no se guardan en el repositorio.

## Estructura

| Carpeta | Qué hay |
|---|---|
| `resources/views/components` | Componentes Livewire de cada módulo (formulario y listado) |
| `resources/views/pages` | Páginas de cada módulo |
| `app/Services` | Reglas de negocio con transacciones: pedidos, caja, rutas, entregas, stock y compras |
| `app/Http/Requests` | Validaciones |
| `app/Http/Controllers/Api` y `routes/api.php` | API REST (respuestas JSON) |
| `config/permisos.php` | Qué rol o persona puede usar cada botón |
| `database/migrations` | Tablas con sus claves foráneas |

## Autorización por roles

Iniciar sesión no da permiso para todo: cada acción se valida con un Gate (`app/Providers/AppServiceProvider.php`).
`Gate::authorize(...)` en el servidor es la barrera real (responde 403); `@can` solo oculta botones.
Los permisos de cada botón se cambian en `config/permisos.php`, por rol o por persona.

Roles: **admin** (dueño), **almacenero**, **vendedora** (recepcionista: atención al cliente y caja) y **repartidor**.

### Sedes

La empresa tiene dos almacenes que se reparten la ciudad de Quillabamba. Cada uno tiene su recepcionista y dos repartidores:

| Sede | Zonas que atiende | Personal |
|---|---|---|
| Almacén N°1 - Jr. Kiteni (Principal) | Zona 1 (mitad norte) | 1 recepcionista, 2 repartidores |
| Almacén N°2 - Av. 25 de Julio (Sucursal) | Zona 2 (mitad sur) | 1 recepcionista, 2 repartidores |

El cliente puede llamar a cualquiera de las dos recepcionistas: el pedido se asigna a la sede que atiende la zona del cliente
(la más cercana), y esa sede lo despacha con sus repartidores. La zona sale de la **calle** de la dirección: cada calle
pertenece a la zona del almacén más cercano (lista en **Almacenes**). Si la calle es nueva, el sistema la ubica en
OpenStreetMap (gratis, necesita internet), la asigna al almacén más cercano y la guarda. La sede de cada empleado se edita
en **Empleados**. El almacenero lleva el stock de los dos almacenes.

| Acción | admin | almacenero | vendedora | repartidor |
|---|---|---|---|---|
| Clientes: ver, registrar, editar, eliminar | Sí | No (403) | Sí | No (403) |
| Pedidos: tomar, editar, confirmar, cancelar (boleta/factura, vale FISE, comentario) | Sí | No (403) | Sí | No (403) |
| Caja: cobros, pagos a cuenta, verificar Yape del repartidor, compromiso de pago, comprobante | Sí | No (403) | Sí | No (403) |
| Rutas: asignar pedidos y planificar | Sí | No (403) | Sí | No (403) |
| Rutas: ver | Sí | No (403) | Sí | Solo las suyas |
| Rutas: iniciar y completar | Sí | No (403) | Sí | Solo las suyas |
| Rutas: sugerir recorrido | No | No | No | Solo las suyas |
| Entregas: ver | Sí | Sí | Sí | Solo las suyas |
| Entregas: registrar (vacíos recibidos, cobro, foto del Yape) | Sí | No (403) | Sí | Solo pedidos de sus rutas |
| Stock y balones: ver; kardex | Sí | Sí | Sí | No (403) |
| Registrar compras y movimientos de stock | Sí | Sí | No (403) | No (403) |
| Crear, editar y eliminar balones | Sí | No (403) | No (403) | No (403) |
| Compras, almacenes y proveedores (lista) | Sí | Sí | No (403) | No (403) |
| Proveedores: crear, editar, eliminar | Sí | No (403) | No (403) | No (403) |
| Motos, empleados y usuarios | Sí | No (403) | No (403) | No (403) |

Cada rol entra a su módulo: admin a Clientes, vendedora a Pedidos, repartidor a Rutas y almacenero a Stock.

Los módulos que no le corresponden no aparecen en su menú y, si escribe la dirección a mano, recibe 403.

El cobro que registra el repartidor queda **por verificar**: solo cuenta para el saldo cuando la vendedora lo verifica en Caja
(o lo rechaza si el Yape no llegó). Las capturas no son públicas: se guardan en `storage/app/private/capturas`.

## Motos de reparto

El reparto a casas y negocios se hace en **motos lineales** (la mayoría Wanxin). Cada moto es de una sede y tiene su repartidor.

- Por viaje lleva los balones de 10 kg que indique la moto (normalmente 2, uno a cada lado) o **un solo balón de 45 kg**.
- Si la ruta tiene más carga, el repartidor hace varios viajes al almacén: la ruta muestra, por ejemplo, "3 de 10 kg + 1 de 45 kg · 3 viajes".
- Al planificar la ruta, al elegir el repartidor se pone su moto; si no se elige moto, al iniciar la ruta sale en la suya.
- La placa acepta los formatos de moto del Perú: `4521-1X`, `AB-1234` y el nuevo `ABC-1234`.

## Uso desde el celular (repartidores)

Las páginas se adaptan a la pantalla del celular: el menú pasa a una barra deslizable y el formulario aparece primero.
El repartidor ve en **Rutas** los pedidos nuevos de su sede (se actualiza cada 15 s y, si activa los avisos, suena y vibra),
con botones para **Llamar**, **Ver en mapa** y **Registrar entrega** (cobro, foto del Yape, vacíos y comentario).

Para entrar desde un celular conectado al mismo WiFi que la PC:

1. `npm run build` (en el celular no funciona `npm run dev`; si lo tenías abierto, ciérralo)
2. `php artisan serve --host=0.0.0.0 --port=8000`
3. En el celular abre `http://IP-DE-LA-PC:8000` (la IP sale con `ipconfig`, por ejemplo 192.168.1.35)
