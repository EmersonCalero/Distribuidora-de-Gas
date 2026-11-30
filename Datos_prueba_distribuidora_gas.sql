-- ============================================================
-- Datos ficticios de prueba - db_distribuidoras_gas
-- Cómo usarlo: phpMyAdmin > base db_distribuidoras_gas > pestaña Importar > elegir este archivo > Importar.
-- (Usa DELETE en orden de dependencias para no chocar con las claves foráneas.)
-- ATENCIÓN: este script BORRA los datos de negocio actuales (clientes, pedidos, stock, etc.).
-- No toca la tabla `users` (tu usuario del login). Requiere que ya existan las tablas (php artisan migrate).
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET @u = (SELECT MIN(id) FROM users);

DELETE FROM entregas;
DELETE FROM movimientos_stock;
DELETE FROM pedidos;
DELETE FROM rutas_entrega;
DELETE FROM compras;
DELETE FROM stock_balones;
DELETE FROM clientes;
DELETE FROM empleados;
DELETE FROM usuarios;
DELETE FROM proveedores;
DELETE FROM vehiculos;
DELETE FROM almacenes;
DELETE FROM balones;
ALTER TABLE entregas AUTO_INCREMENT = 1;
ALTER TABLE movimientos_stock AUTO_INCREMENT = 1;
ALTER TABLE pedidos AUTO_INCREMENT = 1;
ALTER TABLE rutas_entrega AUTO_INCREMENT = 1;
ALTER TABLE compras AUTO_INCREMENT = 1;
ALTER TABLE stock_balones AUTO_INCREMENT = 1;
ALTER TABLE clientes AUTO_INCREMENT = 1;
ALTER TABLE empleados AUTO_INCREMENT = 1;
ALTER TABLE usuarios AUTO_INCREMENT = 1;
ALTER TABLE proveedores AUTO_INCREMENT = 1;
ALTER TABLE vehiculos AUTO_INCREMENT = 1;
ALTER TABLE almacenes AUTO_INCREMENT = 1;
ALTER TABLE balones AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO usuarios (nombre, apellido, dni, telefono, direccion, genero, fecha_nacimiento, email, created_at, updated_at) VALUES
('Carmen', 'Huamán Quispe', '70000001', '900000001', 'Av. Sol 120', 'F', '1985-03-12', 'carmen.huaman@ejemplo.test', NOW(), NOW()),
('Pedro', 'Condori Mamani', '70000002', '900000002', 'Calle Mercaderes 45', 'M', '1979-07-21', 'pedro.condori@ejemplo.test', NOW(), NOW()),
('Rosa', 'Vargas Cusi', '70000003', '900000003', 'Jr. Ayacucho 310', 'F', '1990-11-02', 'rosa.vargas@ejemplo.test', NOW(), NOW()),
('Jorge', 'Ccori Apaza', '70000004', '900000004', 'Av. Industrial 800', 'M', '1975-01-30', 'jorge.ccori@ejemplo.test', NOW(), NOW()),
('Elena', 'Salas Puma', '70000005', '900000005', 'Calle Tullumayo 22', 'F', '1988-05-17', 'elena.salas@ejemplo.test', NOW(), NOW()),
('Mario', 'Paucar Huallpa', '70000006', '900000006', 'Av. Grau 560', 'M', '1982-09-09', 'mario.paucar@ejemplo.test', NOW(), NOW()),
('Julia', 'Mendoza Rojas', '70000007', '900000007', 'Jr. Cusco 77', 'F', '1993-12-25', 'julia.mendoza@ejemplo.test', NOW(), NOW()),
('Hugo', 'Ttito Layme', '70000008', '900000008', 'Calle Plateros 15', 'M', '1971-04-04', 'hugo.ttito@ejemplo.test', NOW(), NOW()),
('Ana', 'Cusihuamán Pillco', '70000009', '900000009', 'Av. Los Incas 902', 'F', '1996-08-14', 'ana.cusihuaman@ejemplo.test', NOW(), NOW()),
('Diego', 'Flores Ancco', '70000010', '900000010', 'Calle Belén 33', 'M', '2000-02-28', 'diego.flores@ejemplo.test', NOW(), NOW()),
('Luis', 'Ramos Soto', '70000011', '900000011', 'Jr. Lima 410', 'M', '1992-06-06', 'luis.ramos@ejemplo.test', NOW(), NOW()),
('Carlos', 'Quispe Torres', '70000012', '900000012', 'Av. Perú 205', 'M', '1989-10-10', 'carlos.quispe@ejemplo.test', NOW(), NOW()),
('Marcos', 'Huamán Lazo', '70000013', '900000013', 'Calle Unión 88', 'M', '1994-03-19', 'marcos.huaman@ejemplo.test', NOW(), NOW()),
('Sandra', 'López Vera', '70000014', '900000014', 'Jr. Arequipa 150', 'F', '1991-07-07', 'sandra.lopez@ejemplo.test', NOW(), NOW()),
('Paola', 'Ríos Ccama', '70000015', '900000015', 'Av. Tacna 64', 'F', '1987-01-15', 'paola.rios@ejemplo.test', NOW(), NOW()),
('Raúl', 'Mora Chávez', '70000016', '900000016', 'Jr. Puno 270', 'M', '1983-11-23', 'raul.mora@ejemplo.test', NOW(), NOW());

INSERT INTO clientes (usuario_id, tipo_cliente, ruc, es_frecuente, zona, direccion, dia_compra_habitual, notas, activo, created_at, updated_at) VALUES
(1, 'residencial', NULL, 1, 'Centro', 'Av. Sol 120', 'Lunes', 'Prefiere entrega por la mañana', 1, NOW(), NOW()),
(2, 'comercial', '20601234567', 0, 'Centro', 'Calle Mercaderes 45', 'Viernes', 'Restaurante: pide balones grandes', 1, NOW(), NOW()),
(3, 'residencial', NULL, 0, 'Norte', 'Jr. Ayacucho 310', NULL, NULL, 1, NOW(), NOW()),
(4, 'industrial', '20601234568', 1, 'Sur', 'Av. Industrial 800', 'Miércoles', 'Panadería industrial', 1, NOW(), NOW()),
(5, 'residencial', NULL, 0, 'Centro', 'Calle Tullumayo 22', NULL, NULL, 1, NOW(), NOW()),
(6, 'comercial', NULL, 0, 'Norte', 'Av. Grau 560', 'Martes', 'Tienda de abarrotes', 1, NOW(), NOW()),
(7, 'residencial', NULL, 0, 'Sur', 'Jr. Cusco 77', NULL, 'Cliente inactivo (se mudó)', 0, NOW(), NOW()),
(8, 'residencial', NULL, 0, 'Centro', 'Calle Plateros 15', NULL, NULL, 1, NOW(), NOW()),
(9, 'residencial', NULL, 1, 'Norte', 'Av. Los Incas 902', 'Sábado', NULL, 1, NOW(), NOW()),
(10, 'residencial', NULL, 0, 'Sur', 'Calle Belén 33', NULL, 'Cliente sin pedidos (sirve para probar Eliminar)', 1, NOW(), NOW());

INSERT INTO empleados (usuario_id, turno, cargo, hora_ingreso, hora_salida, activo, created_at, updated_at) VALUES
(11, 'manana', 'Vendedor', '08:00:00', '16:00:00', 1, NOW(), NOW()),
(12, 'manana', 'Repartidor', '08:00:00', '16:00:00', 1, NOW(), NOW()),
(13, 'tarde', 'Repartidor', '14:00:00', '22:00:00', 1, NOW(), NOW()),
(14, 'tarde', 'Vendedor', '14:00:00', '22:00:00', 1, NOW(), NOW());

INSERT INTO proveedores (ruc, razon_social, telefono, direccion, created_at, updated_at) VALUES
('20100000011', 'Gasol Perú SAC', '910000001', 'Parque Industrial Lote 4, Cusco', NOW(), NOW()),
('20100000012', 'Andina Gas EIRL', '910000002', 'Av. Los Pinos 500, Cusco', NOW(), NOW()),
('20100000013', 'Proveedor sin compras SAC', '910000003', 'Jr. Nuevo 10, Cusco', NOW(), NOW());

INSERT INTO vehiculos (placa, marca, modelo, capacidad_balones, estado, created_at, updated_at) VALUES
('ABC-101', 'Hyundai', 'H100', 40, 'disponible', NOW(), NOW()),
('DEF-202', 'Toyota', 'Hilux', 60, 'en_ruta', NOW(), NOW()),
('GHI-303', 'Kia', 'K2700', 80, 'mantenimiento', NOW(), NOW());

INSERT INTO almacenes (nombre, direccion, capacidad, created_at, updated_at) VALUES
('Almacén Central', 'Av. Industrial 100', 1000, NOW(), NOW()),
('Almacén Norte', 'Jr. Los Olivos 250', 800, NOW(), NOW()),
('Almacén Sur (vacío)', 'Calle Sur 5', 500, NOW(), NOW());

INSERT INTO balones (codigo, marca, capacidad_kg, precio_venta, estado, created_at, updated_at) VALUES
('B05', 'Gasol', 5, 30, 'activo', NOW(), NOW()),
('B10', 'Gasol', 10, 50, 'activo', NOW(), NOW()),
('B15', 'Andina Gas', 15, 70, 'activo', NOW(), NOW()),
('B45', 'Andina Gas', 45, 180, 'activo', NOW(), NOW()),
('B20', 'Gasol', 20, 100, 'inactivo', NOW(), NOW());

INSERT INTO stock_balones (balon_id, almacen_id, stock_llenos, stock_vacios, stock_mantenimiento, stock_mal_estado, created_at, updated_at) VALUES
(1, 1, 250, 20, 2, 0, NOW(), NOW()),
(2, 1, 80, 40, 3, 1, NOW(), NOW()),
(3, 1, 30, 10, 0, 0, NOW(), NOW()),
(4, 1, 0, 5, 0, 0, NOW(), NOW()),
(1, 2, 45, 10, 0, 0, NOW(), NOW()),
(2, 2, 120, 30, 1, 0, NOW(), NOW()),
(3, 2, 0, 0, 0, 0, NOW(), NOW()),
(4, 2, 60, 12, 0, 2, NOW(), NOW());

INSERT INTO compras (proveedor_id, balon_id, almacen_id, cantidad, precio_unitario, total, created_at, updated_at) VALUES
(1, 1, 1, 300, 21, 6300, NOW(), NOW()),
(1, 2, 1, 200, 35, 7000, NOW(), NOW()),
(2, 3, 1, 60, 49, 2940, NOW(), NOW()),
(2, 4, 1, 50, 126, 6300, NOW(), NOW()),
(1, 2, 2, 150, 35, 5250, NOW(), NOW()),
(2, 4, 2, 80, 126, 10080, NOW(), NOW());

INSERT INTO rutas_entrega (numero_ruta, zona, ubicaciones_incluidas, vehiculo_id, empleado_id, estado, fecha_inicio, fecha_fin, pedidos_planificados, pedidos_completados, created_at, updated_at) VALUES
('R-20261101-AAAA', 'Centro', 'Av. Sol 120
Calle Tullumayo 22
Calle Plateros 15', 1, 2, 'completada', DATE_SUB(NOW(), INTERVAL 19 DAY), DATE_SUB(NOW(), INTERVAL 19 DAY), 5, 5, NOW(), NOW()),
('R-20261129-BBBB', 'Norte', 'Jr. Ayacucho 310
Av. Grau 560
Av. Los Incas 902', 2, 3, 'en_transito', NOW(), NULL, 3, 0, NOW(), NOW()),
('R-20261129-CCCC', 'Sur', 'Av. Industrial 800
Av. Industrial 800', NULL, NULL, 'planificada', NULL, NULL, 2, 0, NOW(), NOW());

INSERT INTO pedidos (cliente_id, empleado_id, balon_id, ruta_id, cantidad, precio_unitario, total, estado, created_at, updated_at) VALUES
(1, 1, 2, 1, 2, 50, 100, 'entregado', DATE_SUB(NOW(), INTERVAL 120 DAY), DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 1, 2, 1, 2, 50, 100, 'entregado', DATE_SUB(NOW(), INTERVAL 90 DAY), DATE_SUB(NOW(), INTERVAL 90 DAY)),
(1, 1, 1, 1, 1, 30, 30, 'entregado', DATE_SUB(NOW(), INTERVAL 60 DAY), DATE_SUB(NOW(), INTERVAL 60 DAY)),
(5, 1, 2, 1, 1, 50, 50, 'entregado', DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 30 DAY)),
(8, 1, 3, 1, 1, 70, 70, 'entregado', DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3, 1, 2, 2, 2, 50, 100, 'en_ruta', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(6, 1, 4, 2, 1, 180, 180, 'en_ruta', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(9, 1, 1, 2, 3, 30, 90, 'en_ruta', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(4, 1, 4, 3, 2, 180, 360, 'confirmado', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(4, 1, 3, 3, 1, 70, 70, 'confirmado', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(2, 1, 2, NULL, 2, 50, 100, 'confirmado', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(3, 1, 1, NULL, 2, 30, 60, 'confirmado', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(4, 1, 4, NULL, 1, 180, 180, 'confirmado', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(1, 1, 2, NULL, 1, 50, 50, 'confirmado', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(2, 1, 3, NULL, 1, 70, 70, 'pendiente', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(5, 1, 2, NULL, 3, 50, 150, 'pendiente', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(9, 1, 1, NULL, 1, 30, 30, 'pendiente', DATE_SUB(NOW(), INTERVAL 0 DAY), DATE_SUB(NOW(), INTERVAL 0 DAY)),
(6, 1, 2, NULL, 1, 50, 50, 'cancelado', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
(8, 1, 1, NULL, 2, 30, 60, 'cancelado', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO entregas (pedido_id, ruta_id, balones_entregados, balones_retornados, observaciones, created_at, updated_at) VALUES
(1, 1, 2, 2, 'Entrega sin novedad', NOW(), NOW()),
(2, 1, 2, 2, NULL, NOW(), NOW()),
(3, 1, 1, 1, NULL, NOW(), NOW()),
(4, 1, 1, 1, 'Cliente no estaba, recibió el vecino', NOW(), NOW()),
(5, 1, 1, 0, NULL, NOW(), NOW());

INSERT INTO movimientos_stock (user_id, balon_id, almacen_id, proveedor_id, pedido_id, tipo, estado_balon, cantidad, motivo, observacion, created_at, updated_at) VALUES
(@u, 1, 1, 1, NULL, 'entrada', 'lleno', 300, 'compra', 'Compra de ejemplo', NOW(), NOW()),
(@u, 2, 1, 1, NULL, 'entrada', 'lleno', 200, 'compra', 'Compra de ejemplo', NOW(), NOW()),
(@u, 3, 1, 2, NULL, 'entrada', 'lleno', 60, 'compra', 'Compra de ejemplo', NOW(), NOW()),
(@u, 4, 1, 2, NULL, 'entrada', 'lleno', 50, 'compra', 'Compra de ejemplo', NOW(), NOW()),
(@u, 2, 2, 1, NULL, 'entrada', 'lleno', 150, 'compra', 'Compra de ejemplo', NOW(), NOW()),
(@u, 4, 2, 2, NULL, 'entrada', 'lleno', 80, 'compra', 'Compra de ejemplo', NOW(), NOW()),
(@u, 2, 1, NULL, 1, 'salida', 'lleno', 2, 'pedido', NULL, NOW(), NOW()),
(@u, 2, 1, NULL, 2, 'salida', 'lleno', 2, 'pedido', NULL, NOW(), NOW()),
(@u, 1, 1, NULL, 3, 'salida', 'lleno', 1, 'pedido', NULL, NOW(), NOW()),
(@u, 2, 1, NULL, 4, 'salida', 'lleno', 1, 'pedido', NULL, NOW(), NOW()),
(@u, 3, 1, NULL, 5, 'salida', 'lleno', 1, 'pedido', NULL, NOW(), NOW()),
(@u, 2, 1, NULL, 6, 'salida', 'lleno', 2, 'pedido', NULL, NOW(), NOW()),
(@u, 4, 1, NULL, 7, 'salida', 'lleno', 1, 'pedido', NULL, NOW(), NOW()),
(@u, 1, 1, NULL, 8, 'salida', 'lleno', 3, 'pedido', NULL, NOW(), NOW()),
(@u, 4, 1, NULL, 9, 'salida', 'lleno', 2, 'pedido', NULL, NOW(), NOW()),
(@u, 3, 1, NULL, 10, 'salida', 'lleno', 1, 'pedido', NULL, NOW(), NOW()),
(@u, 2, 1, NULL, 11, 'salida', 'lleno', 2, 'pedido', NULL, NOW(), NOW()),
(@u, 1, 1, NULL, 12, 'salida', 'lleno', 2, 'pedido', NULL, NOW(), NOW()),
(@u, 4, 1, NULL, 13, 'salida', 'lleno', 1, 'pedido', NULL, NOW(), NOW()),
(@u, 2, 1, NULL, 14, 'salida', 'lleno', 1, 'pedido', NULL, NOW(), NOW()),
(@u, 2, 1, NULL, 1, 'entrada', 'vacio', 2, 'devolucion', NULL, NOW(), NOW()),
(@u, 2, 1, NULL, 2, 'entrada', 'vacio', 2, 'devolucion', NULL, NOW(), NOW()),
(@u, 1, 1, NULL, 3, 'entrada', 'vacio', 1, 'devolucion', NULL, NOW(), NOW()),
(@u, 2, 1, NULL, 4, 'entrada', 'vacio', 1, 'devolucion', NULL, NOW(), NOW());
