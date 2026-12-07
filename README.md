<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).


## Autorización por roles

Iniciar sesión no da permiso para todo: cada acción se valida con un Gate (`app/Providers/AppServiceProvider.php`).
`Gate::authorize(...)` en el servidor es la barrera real (responde 403); `@can` solo oculta botones.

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

## Datos y cuentas

Los datos de la empresa no están en el código: se cargan importando `Datos_prueba_distribuidora_gas.sql` en phpMyAdmin
y después se registran desde el sistema.

1. `php artisan migrate`
2. `php artisan db:seed --class=UsuarioSeeder` (crea una cuenta de prueba por rol si aún no existe ninguna de ese rol)
3. Importar `Datos_prueba_distribuidora_gas.sql` en phpMyAdmin (también vincula la vendedora y el repartidor con su ficha de empleado)

Cuentas de prueba (contraseña `password`; cámbiala con tinker): `almacenero@distribuidora.test`, `vendedora@distribuidora.test`
y `repartidor@distribuidora.test`. Si la base está vacía, `php artisan db:seed` crea además `admin@distribuidora.test`.

## Uso desde el celular (repartidores)

Las páginas se adaptan a la pantalla del celular: el menú pasa a una barra deslizable y el formulario aparece primero.
El repartidor ve en **Rutas** los pedidos nuevos de su sede (se actualiza cada 15 s y, si activa los avisos, suena y vibra),
con botones para **Llamar**, **Ver en mapa** y **Registrar entrega** (cobro, foto del Yape, vacíos y comentario).

Para entrar desde un celular conectado al mismo WiFi que la PC:

1. `npm run build` (en el celular no funciona `npm run dev`; si lo tenías abierto, ciérralo)
2. `php artisan serve --host=0.0.0.0 --port=8000`
3. En el celular abre `http://IP-DE-LA-PC:8000` (la IP sale con `ipconfig`, por ejemplo 192.168.1.35)
