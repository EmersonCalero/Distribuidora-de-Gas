-- ============================================================
-- Datos de la distribuidora de gas (Quillabamba, La Convención - Cusco)
-- Los almacenes, los clientes y los repartos están solo dentro de la ciudad de Quillabamba
-- (calles reales tomadas de Google Maps; los números de casa son ficticios).
-- Dos sedes se reparten la ciudad en dos zonas, cada una con su recepcionista y dos repartidores:
--   Zona 1 -> Almacén N°1 (Principal, Jr. Kiteni):     la mitad norte de la ciudad
--   Zona 2 -> Almacén N°2 (Sucursal, Av. 25 de Julio): la mitad sur
-- Cada calle pertenece a la zona del almacén que tiene más cerca.
-- Cualquiera de las dos recepcionistas toma el pedido; lo despacha la sede de la zona del cliente.
-- Base: db_distribuidoras_gas
--
-- Cómo usarlo:
--   1) php artisan migrate                       (crea las tablas y columnas nuevas)
--   2) Cuentas de login: php artisan db:seed --class=UsuarioSeeder, o las del README con tinker
--   3) phpMyAdmin > db_distribuidoras_gas > Importar > este archivo > Importar
--
-- ATENCIÓN: BORRA los datos de negocio actuales (clientes, pedidos, caja, stock, etc.)
-- y los reemplaza por estos. No borra las cuentas de login (`users`): solo vincula la
-- vendedora y el repartidor con su ficha de empleado.
-- Los nombres, DNI, RUC, teléfonos y placas son ficticios.
-- Las fechas son relativas al día en que se importa (hoy, hace 3 días, etc.).
-- ============================================================
SET NAMES utf8mb4;

-- Cuentas de login que firman los movimientos y cobros (si falta un rol, se usa el admin)
SET @admin = COALESCE((SELECT MIN(id) FROM users WHERE rol = 'admin'), (SELECT MIN(id) FROM users));
SET @vend1 = COALESCE((SELECT MIN(id) FROM users WHERE email = 'rosmery@recepcion.distribuidora.pe'),
                      (SELECT MIN(id) FROM users WHERE rol = 'vendedora'), @admin);
SET @vend2 = COALESCE((SELECT MIN(id) FROM users WHERE email = 'milagros@recepcion.distribuidora.pe'), @vend1);
SET @rep1  = COALESCE((SELECT MIN(id) FROM users WHERE email = 'aurelio@repartidor.distribuidora.pe'),
                      (SELECT MIN(id) FROM users WHERE rol = 'repartidor'), @admin);
SET @rep2  = COALESCE((SELECT MIN(id) FROM users WHERE email = 'wilber@repartidor.distribuidora.pe'), @rep1);
SET @alm   = COALESCE((SELECT MIN(id) FROM users WHERE email = 'jefferson@almacen.distribuidora.pe'),
                    (SELECT MIN(id) FROM users WHERE rol = 'almacenero'), @admin);

-- Fechas relativas
SET @d30 = DATE_SUB(CURDATE(), INTERVAL 30 DAY);
SET @d17 = DATE_SUB(CURDATE(), INTERVAL 17 DAY);
SET @d10 = DATE_SUB(CURDATE(), INTERVAL 10 DAY);
SET @d3  = DATE_SUB(CURDATE(), INTERVAL 3 DAY);
SET @d2  = DATE_SUB(CURDATE(), INTERVAL 2 DAY);
SET @d1  = DATE_SUB(CURDATE(), INTERVAL 1 DAY);
SET @hoy = CURDATE();
SET @man = DATE_ADD(CURDATE(), INTERVAL 1 DAY);
SET @sab = DATE_ADD(CURDATE(), INTERVAL 2 DAY);

-- ------------------------------------------------------------
-- Limpieza (en orden de dependencias)
-- ------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;

UPDATE users SET empleado_id = NULL;

DELETE FROM calles;
DELETE FROM pagos;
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

ALTER TABLE calles AUTO_INCREMENT = 1;
ALTER TABLE pagos AUTO_INCREMENT = 1;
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

-- ------------------------------------------------------------
-- Almacenes (sedes) y zonas de la ciudad que atiende cada una
-- ------------------------------------------------------------
INSERT INTO almacenes (id, nombre, direccion, capacidad, zonas, latitud, longitud, created_at, updated_at) VALUES
(1, 'Almacén N°1 - Jr. Kiteni (Principal)', 'Jr. Kiteni s/n, Quillabamba', 1500, 'Zona 1', -12.8585513, -72.6949548, NOW(), NOW()),
(2, 'Almacén N°2 - Av. 25 de Julio (Sucursal)', 'Av. 25 de Julio s/n, Quillabamba', 800, 'Zona 2', -12.8701619, -72.6942027, NOW(), NOW());

-- ------------------------------------------------------------
-- Balones: Solgas y Mas Gas, línea premium y standard, de 10 kg y 45 kg
-- (precios de venta al público con IGV incluido)
-- ------------------------------------------------------------
INSERT INTO balones (id, codigo, marca, tipo, capacidad_kg, precio_venta, estado, created_at, updated_at) VALUES
(1, 'SOL-10P', 'Solgas',  'premium',  10.00,  70.00, 'activo', NOW(), NOW()),
(2, 'SOL-10S', 'Solgas',  'standard', 10.00,  65.00, 'activo', NOW(), NOW()),
(3, 'MAS-10P', 'Mas Gas', 'premium',  10.00,  70.00, 'activo', NOW(), NOW()),
(4, 'MAS-10S', 'Mas Gas', 'standard', 10.00,  65.00, 'activo', NOW(), NOW()),
(5, 'SOL-45P', 'Solgas',  'premium',  45.00, 250.00, 'activo', NOW(), NOW()),
(6, 'SOL-45S', 'Solgas',  'standard', 45.00, 235.00, 'activo', NOW(), NOW()),
(7, 'MAS-45P', 'Mas Gas', 'premium',  45.00, 250.00, 'activo', NOW(), NOW()),
(8, 'MAS-45S', 'Mas Gas', 'standard', 45.00, 235.00, 'activo', NOW(), NOW());

-- ------------------------------------------------------------
-- Calles de Quillabamba (ubicación tomada de Google Maps). Cada calle pertenece a la zona
-- del almacén más cercano. Con esto el sistema detecta la zona, y la sede, al escribir la
-- dirección; si la calle es nueva, la ubica en OpenStreetMap y la agrega sola.
-- ------------------------------------------------------------
INSERT INTO calles (nombre, zona, latitud, longitud, created_at, updated_at) VALUES
('Jr. Kiteni', 'Zona 1', -12.8585513, -72.6949548, NOW(), NOW()),
('Av. Ricardo Palma', 'Zona 1', -12.8594086, -72.696256, NOW(), NOW()),
('Jr. Quillabamba', 'Zona 1', -12.8608668, -72.6940813, NOW(), NOW()),
('Jr. Martín Pío Concha', 'Zona 1', -12.8611589, -72.6929039, NOW(), NOW()),
('Jr. Dos de Mayo', 'Zona 1', -12.8620551, -72.6945187, NOW(), NOW()),
('Jr. 2 de Mayo', 'Zona 1', -12.8620551, -72.6945187, NOW(), NOW()),
('Jr. Espinar', 'Zona 1', -12.8634132, -72.6936136, NOW(), NOW()),
('Jr. Libertad', 'Zona 1', -12.8635867, -72.6918226, NOW(), NOW()),
('Av. Bolognesi', 'Zona 1', -12.8640055, -72.6945856, NOW(), NOW()),
('Av. General Gamarra', 'Zona 1', -12.8629677, -72.6913917, NOW(), NOW()),
('Jr. San Martín', 'Zona 2', -12.8651181, -72.6941662, NOW(), NOW()),
('Av. Miguel Grau', 'Zona 2', -12.8651748, -72.6948531, NOW(), NOW()),
('Jr. Vilcanota', 'Zona 2', -12.8678361, -72.6896639, NOW(), NOW()),
('Jr. Cahuide', 'Zona 2', -12.8678236, -72.6893555, NOW(), NOW()),
('Jr. Puno', 'Zona 2', -12.8669665, -72.6913706, NOW(), NOW()),
('Av. 25 de Julio', 'Zona 2', -12.8701619, -72.6942027, NOW(), NOW()),
('Jr. Sambaray', 'Zona 2', -12.8723954, -72.6909908, NOW(), NOW()),
('Jr. Tacna', 'Zona 2', -12.879266, -72.6894709, NOW(), NOW()),
('Confraternidad', 'Zona 2', -12.8740998, -72.6917338, NOW(), NOW());

-- ------------------------------------------------------------
-- Proveedores (plantas envasadoras / mayoristas en Cusco)
-- ------------------------------------------------------------
INSERT INTO proveedores (id, ruc, razon_social, telefono, direccion, created_at, updated_at) VALUES
(1, '20100000011', 'Solgas - Planta Envasadora Cusco', '984000001', 'Parque Industrial, Wanchaq - Cusco', NOW(), NOW()),
(2, '20100000022', 'Mas Gas - Distribuidor Mayorista Cusco', '984000002', 'Av. Huayruropata 1520, Wanchaq - Cusco', NOW(), NOW());

-- ------------------------------------------------------------
-- Personas: empleados (1-7) y clientes (8-19)
-- ------------------------------------------------------------
INSERT INTO usuarios (id, nombre, apellido, dni, telefono, direccion, genero, fecha_nacimiento, email, created_at, updated_at) VALUES
(1,  'Rosmery', 'Quispe Huamán',   '45871236', '974512368', 'Jr. San Martín 140, Quillabamba', 'F', '1996-04-18', 'rosmery.quispe@ejemplo.test', NOW(), NOW()),
(2,  'Milagros', 'Tupa Ccori',     '46598731', '965412378', 'Jr. Puno 210, Quillabamba',       'F', '1998-02-09', 'milagros.tupa@ejemplo.test', NOW(), NOW()),
(3,  'Aurelio', 'Ccahuana Puma',   '46231578', '958741236', 'Jr. Vilcanota 215, Quillabamba',  'M', '1990-09-02', 'aurelio.ccahuana@ejemplo.test', NOW(), NOW()),
(4,  'Edwin',   'Huallpa Condori', '47125896', '951236874', 'Jr. Dos de Mayo 118, Quillabamba', 'M', '1993-01-27', 'edwin.huallpa@ejemplo.test', NOW(), NOW()),
(5,  'Wilber',  'Choque Ayma',     '45698712', '963258741', 'Jr. Sambaray 305, Quillabamba',   'M', '1992-06-30', 'wilber.choque@ejemplo.test', NOW(), NOW()),
(6,  'Ronald',  'Puma Villca',     '48712365', '974125836', 'Av. 25 de Julio Mz. F Lt. 3, Quillabamba', 'M', '1995-12-12', 'ronald.puma@ejemplo.test', NOW(), NOW()),
(7,  'Jefferson', 'Ayma Choque',   '44589632', '962145873', 'Av. Bolognesi 410, Quillabamba',  'M', '1988-11-11', 'jefferson.ayma@ejemplo.test', NOW(), NOW()),
(8, 'Gladys',  'Mamani Torres',   '41258963', '984521036', 'Jr. Libertad 420, Quillabamba',    'F', '1979-06-15', NULL, NOW(), NOW()),
(9, 'Julio',   'Ttito Salas',     '42369874', '973654128', 'Av. Ricardo Palma 318, Quillabamba', 'M', '1985-03-08', NULL, NOW(), NOW()),
(10, 'Marleny', 'Choque Quispe',   '45871239', '965874123', 'Jr. Espinar 230, Quillabamba',   'F', '1982-12-01', 'polleria.buensabor@ejemplo.test', NOW(), NOW()),
(11, 'Rubén',   'Álvarez Cusi',    '40125478', '984102365', 'Jr. Martín Pío Concha 410, Quillabamba', 'M', '1975-08-20', 'restaurante.laconvencion@ejemplo.test', NOW(), NOW()),
(12, 'Teodora', 'Huamán Ccori',    '43698521', '956321478', 'Jr. Quillabamba 207, Quillabamba', 'F', '1968-02-14', NULL, NOW(), NOW()),
(13, 'Fredy',   'Puma Layme',      '42015896', '974120365', 'Jr. Sambaray 140, Quillabamba',   'M', '1980-05-30', 'hostal.riourubamba@ejemplo.test', NOW(), NOW()),
(14, 'Lucía',   'Condori Ramos',   '46985214', '951478523', 'Av. 25 de Julio Mz. C Lt. 8, Quillabamba', 'F', '1991-07-07', NULL, NOW(), NOW()),
(15, 'Mario',   'Quispe Apaza',    '48521036', '962587413', 'Jr. Tacna 260, Quillabamba',      'M', '1998-10-10', NULL, NOW(), NOW()),
(16, 'Delia',   'Ccasa Huamán',    '41236547', '984365201', 'Jr. Kiteni 145, Quillabamba',     'F', '1977-01-19', 'panaderia.santarosa@ejemplo.test', NOW(), NOW()),
(17, 'Renato',  'Cusi Villca',     '47896325', '973210458', 'Av. Miguel Grau 512, Quillabamba', 'M', '1994-09-25', NULL, NOW(), NOW()),
(18, 'Yolanda', 'Huillca Sullca',  '43125698', '974856321', 'Jr. Vilcanota 122, Quillabamba',   'F', '1981-04-22', 'polleria.capital@ejemplo.test', NOW(), NOW()),
(19, 'Walter',  'Jara Mamani',     '42785196', '958963214', 'Jr. Cahuide s/n, Quillabamba',     'M', '1978-10-03', 'polleria.wijama@ejemplo.test', NOW(), NOW());

INSERT INTO empleados (id, usuario_id, almacen_id, turno, cargo, hora_ingreso, hora_salida, activo, created_at, updated_at) VALUES
(1, 1, 1,    'manana', 'Recepcionista', '07:00:00', '15:00:00', 1, NOW(), NOW()),
(2, 2, 2,    'manana', 'Recepcionista', '07:00:00', '15:00:00', 1, NOW(), NOW()),
(3, 3, 1,    'manana', 'Repartidor',    '07:00:00', '15:00:00', 1, NOW(), NOW()),
(4, 4, 1,    'tarde',  'Repartidor',    '12:00:00', '20:00:00', 1, NOW(), NOW()),
(5, 5, 2,    'manana', 'Repartidor',    '07:00:00', '15:00:00', 1, NOW(), NOW()),
(6, 6, 2,    'tarde',  'Repartidor',    '12:00:00', '20:00:00', 1, NOW(), NOW()),
(7, 7, NULL, 'manana', 'Almacenero',    '06:30:00', '14:30:00', 1, NOW(), NOW());

-- ------------------------------------------------------------
-- Motos lineales de reparto (placas ficticias): cada repartidor tiene la suya.
-- capacidad_balones = balones de 10 kg por viaje (uno a cada lado); un balón de 45 kg va solo.
-- Van después de empleados porque cada moto guarda su repartidor (empleado_id).
-- ------------------------------------------------------------
INSERT INTO vehiculos (id, placa, marca, modelo, capacidad_balones, almacen_id, empleado_id, estado, created_at, updated_at) VALUES
(1, '4521-1X',  'Wanxin', 'WX-150 A', 2, 1, 3, 'en_ruta',    NOW(), NOW()),
(2, 'XBC-1027', 'Wanxin', '150-B',    2, 1, 4, 'disponible', NOW(), NOW()),
(3, '4688-3X',  'Wanxin', 'ET150',    2, 2, 5, 'disponible', NOW(), NOW()),
(4, 'XBD-2215', 'Honda',  'CGL 125',  2, 2, 6, 'disponible', NOW(), NOW());

-- RUC de personas naturales con negocio (10 + DNI + dígito) y de empresas (20...): ficticios
INSERT INTO clientes (id, usuario_id, tipo_cliente, nombre_comercial, ruc, es_frecuente, zona, direccion, dia_compra_habitual, notas, activo, created_at, updated_at) VALUES
(1, 8, 'residencial', NULL, NULL,          1, 'Zona 1',     'Jr. Libertad 420 (a media cuadra de la Plaza de Armas)', 'Lunes', 'Prefiere entrega por la mañana', 1, NOW(), NOW()),
(2, 9, 'residencial', NULL, NULL,          0, 'Zona 1', 'Av. Ricardo Palma 318', NULL, NULL, 1, NOW(), NOW()),
(3, 10, 'comercial', 'Pollería El Buen Sabor', '10458712391', 1, 'Zona 1',     'Jr. Espinar 230', 'Miércoles', 'Pollería: usa balones de 45 kg y pide factura', 1, NOW(), NOW()),
(4, 11, 'comercial', 'Restaurante La Convención', '20601234571', 1, 'Zona 1',     'Jr. Martín Pío Concha 410', 'Sábado', 'Paga a fin de semana', 1, NOW(), NOW()),
(5, 12, 'residencial', NULL, NULL,          0, 'Zona 1', 'Jr. Quillabamba 207', NULL, 'Beneficiaria del vale FISE', 1, NOW(), NOW()),
(6, 13, 'comercial', 'Hostal Río Urubamba', '20609876541', 0, 'Zona 2',   'Jr. Sambaray 140', NULL, 'Portón azul; llamar al llegar', 1, NOW(), NOW()),
(7, 14, 'residencial', NULL, NULL,          1, 'Zona 2',   'Av. 25 de Julio Mz. C Lt. 8', 'Viernes', NULL, 1, NOW(), NOW()),
(8, 15, 'residencial', NULL, NULL,          0, 'Zona 2',   'Jr. Tacna 260', NULL, NULL, 1, NOW(), NOW()),
(9, 16, 'comercial', 'Panadería Santa Rosa', '10412365478', 1, 'Zona 1', 'Jr. Kiteni 145', 'Martes', 'Panadería: horno a gas', 1, NOW(), NOW()),
(10, 17, 'residencial', NULL, NULL,          0, 'Zona 2', 'Av. Miguel Grau 512 (frente a la Plaza Grau)', NULL, NULL, 1, NOW(), NOW()),
(11, 18, 'comercial', 'Pollería Capital', '20608451237', 1, 'Zona 2', 'Jr. Vilcanota 122', 'Lunes y jueves', 'Pollería: usa balones de 45 kg y pide factura', 1, NOW(), NOW()),
(12, 19, 'comercial', 'Pollería Wijama', '20609531478', 1, 'Zona 2', 'Jr. Cahuide s/n', 'Martes y viernes', 'Pollería: usa balones de 45 kg y pide factura', 1, NOW(), NOW()),
-- Misma persona que la Pollería Capital (Yolanda): su casa es otra cuenta, con su propia dirección y pedidos
(13, 18, 'residencial', NULL, NULL, 0, 'Zona 2', 'Jr. Cahuide 230', NULL, 'Casa de la encargada de la Pollería Capital', 1, NOW(), NOW());

-- ------------------------------------------------------------
-- Compras a las plantas (hace 30 días)
-- ------------------------------------------------------------
INSERT INTO compras (id, proveedor_id, balon_id, almacen_id, cantidad, precio_unitario, total, created_at, updated_at) VALUES
(1,  1, 1, 1, 120,  52.00,  6240.00, TIMESTAMP(@d30, '09:00:00'), TIMESTAMP(@d30, '09:00:00')),
(2,  1, 2, 1, 150,  48.00,  7200.00, TIMESTAMP(@d30, '09:05:00'), TIMESTAMP(@d30, '09:05:00')),
(3,  2, 3, 1,  80,  52.00,  4160.00, TIMESTAMP(@d30, '10:00:00'), TIMESTAMP(@d30, '10:00:00')),
(4,  2, 4, 1, 120,  48.00,  5760.00, TIMESTAMP(@d30, '10:05:00'), TIMESTAMP(@d30, '10:05:00')),
(5,  1, 5, 1,  20, 205.00,  4100.00, TIMESTAMP(@d30, '09:10:00'), TIMESTAMP(@d30, '09:10:00')),
(6,  1, 6, 1,  15, 192.00,  2880.00, TIMESTAMP(@d30, '09:15:00'), TIMESTAMP(@d30, '09:15:00')),
(7,  2, 7, 1,  10, 205.00,  2050.00, TIMESTAMP(@d30, '10:10:00'), TIMESTAMP(@d30, '10:10:00')),
(8,  2, 8, 1,  12, 192.00,  2304.00, TIMESTAMP(@d30, '10:15:00'), TIMESTAMP(@d30, '10:15:00')),
(9,  1, 2, 2,  60,  48.00,  2880.00, TIMESTAMP(@d30, '14:00:00'), TIMESTAMP(@d30, '14:00:00')),
(10, 2, 4, 2,  50,  48.00,  2400.00, TIMESTAMP(@d30, '14:30:00'), TIMESTAMP(@d30, '14:30:00')),
(11, 1, 1, 2,  60,  52.00,  3120.00, TIMESTAMP(@d30, '14:10:00'), TIMESTAMP(@d30, '14:10:00')),
(12, 2, 3, 2,  40,  52.00,  2080.00, TIMESTAMP(@d30, '14:40:00'), TIMESTAMP(@d30, '14:40:00')),
(13, 1, 5, 2,  10, 205.00,  2050.00, TIMESTAMP(@d30, '14:20:00'), TIMESTAMP(@d30, '14:20:00')),
(14, 1, 6, 2,   8, 192.00,  1536.00, TIMESTAMP(@d30, '14:25:00'), TIMESTAMP(@d30, '14:25:00')),
(15, 2, 7, 2,   6, 205.00,  1230.00, TIMESTAMP(@d30, '14:45:00'), TIMESTAMP(@d30, '14:45:00')),
(16, 2, 8, 2,   6, 192.00,  1152.00, TIMESTAMP(@d30, '14:50:00'), TIMESTAMP(@d30, '14:50:00'));

-- ------------------------------------------------------------
-- Rutas de reparto
--   R1: hace 3 días, Zona 1, Almacén N°1, Aurelio, completada
--   R2: hoy, Zona 1, Almacén N°1, Aurelio (moto Wanxin 4521-1X), en tránsito
--   R3: mañana, Zona 2, Almacén N°2, Wilber (moto Wanxin 4688-3X), planificada; Wilber sugirió el recorrido
-- ------------------------------------------------------------
INSERT INTO rutas_entrega (id, numero_ruta, zona, almacen_id, ubicaciones_incluidas, ruta_sugerida, sugerida_por, sugerida_en, vehiculo_id, empleado_id, estado, fecha_inicio, fecha_fin, pedidos_planificados, pedidos_completados, created_at, updated_at) VALUES
(1, CONCAT('R-', DATE_FORMAT(@d3, '%Y%m%d'), '-Z1A'), 'Zona 1', 1,
    'Jr. Libertad 420 (a media cuadra de la Plaza de Armas)\nJr. Espinar 230 - Pollería El Buen Sabor\nJr. Martín Pío Concha 410 - Restaurante La Convención',
    NULL, NULL, NULL, 1, 3, 'completada', TIMESTAMP(@d3, '09:00:00'), TIMESTAMP(@d3, '12:30:00'), 3, 3,
    TIMESTAMP(@d3, '08:45:00'), TIMESTAMP(@d3, '12:30:00')),
(2, CONCAT('R-', DATE_FORMAT(@hoy, '%Y%m%d'), '-Z1B'), 'Zona 1', 1,
    'Av. Ricardo Palma 318\nJr. Kiteni 145 - Panadería Santa Rosa\nJr. Quillabamba 207',
    NULL, NULL, NULL, 1, 3, 'en_transito', TIMESTAMP(@hoy, '08:15:00'), NULL, 3, 1,
    TIMESTAMP(@hoy, '08:05:00'), TIMESTAMP(@hoy, '08:15:00')),
(3, CONCAT('R-', DATE_FORMAT(@man, '%Y%m%d'), '-Z2A'), 'Zona 2', 2,
    'Av. 25 de Julio Mz. C Lt. 8',
    'Cargar los 2 balones en el Almacén N°2 (Av. 25 de Julio): la clienta está en la misma avenida, Mz. C Lt. 8, así no se cruza el centro.',
    @rep2, TIMESTAMP(@hoy, '10:30:00'), 3, 5, 'planificada', TIMESTAMP(@man, '08:00:00'), NULL, 1, 0,
    TIMESTAMP(@hoy, '09:20:00'), TIMESTAMP(@hoy, '10:30:00'));

-- ------------------------------------------------------------
-- Pedidos: los toma cualquiera de las dos recepcionistas (empleados 1 y 2);
-- almacen_id es la sede que despacha según la zona del cliente
-- ------------------------------------------------------------
INSERT INTO pedidos (id, cliente_id, empleado_id, balon_id, almacen_id, ruta_id, direccion_entrega, cantidad, precio_unitario, total,
    tipo_comprobante, numero_comprobante, ruc_factura, razon_social_factura, usa_fise, codigo_vale_fise, dni_beneficiario_fise, descuento,
    estado, estado_pago, fecha_compromiso_pago, comentario, created_at, updated_at) VALUES
-- Hace 3 días (ruta R1, entregados)
(1, 1, 1, 1, 1, 1, 'Jr. Libertad 420 (a media cuadra de la Plaza de Armas)', 1, 70.00, 70.00,
    'boleta', 'B001-000001', NULL, NULL, 0, NULL, NULL, 0.00,
    'entregado', 'pagado', NULL, NULL, TIMESTAMP(@d3, '08:10:00'), TIMESTAMP(@d3, '10:05:00')),
(2, 3, 1, 5, 1, 1, 'Jr. Espinar 230', 2, 250.00, 500.00,
    'factura', 'F001-000001', '10458712391', 'Marleny Choque Quispe - Pollería El Buen Sabor', 0, NULL, NULL, 0.00,
    'entregado', 'parcial', @sab, 'Pagó el 50 % con Yape; completa el resto el sábado.', TIMESTAMP(@d3, '08:20:00'), TIMESTAMP(@d3, '11:00:00')),
(3, 4, 1, 7, 1, 1, 'Jr. Martín Pío Concha 410', 1, 250.00, 250.00,
    'factura', 'F001-000002', '20601234571', 'Restaurante Turístico La Convención E.I.R.L.', 0, NULL, NULL, 0.00,
    'entregado', 'pendiente', @d1, 'Cliente frecuente: pidió pagar a fin de semana.', TIMESTAMP(@d3, '08:40:00'), TIMESTAMP(@d3, '12:00:00')),
-- Hace 2 días: cancelado por el cliente
(4, 7, 2, 2, 2, NULL, 'Av. 25 de Julio Mz. C Lt. 8', 1, 65.00, 65.00,
    'boleta', 'B001-000002', NULL, NULL, 0, NULL, NULL, 0.00,
    'cancelado', 'pendiente', NULL, 'Canceló: consiguió gas en otra tienda.', TIMESTAMP(@d2, '10:00:00'), TIMESTAMP(@d2, '10:20:00')),
-- Hoy (ruta R2 Zona 1, en tránsito)
(5, 2, 2, 3, 1, 2, 'Av. Ricardo Palma 318', 1, 70.00, 70.00,
    'boleta', 'B001-000003', NULL, NULL, 0, NULL, NULL, 0.00,
    'entregado', 'pendiente', NULL, NULL, TIMESTAMP(@hoy, '07:40:00'), TIMESTAMP(@hoy, '08:40:00')),
(6, 9, 1, 6, 1, 2, 'Jr. Kiteni 145', 1, 235.00, 235.00,
    'factura', 'F001-000003', '10412365478', 'Delia Ccasa Huamán - Panadería Santa Rosa', 0, NULL, NULL, 0.00,
    'en_ruta', 'pendiente', NULL, NULL, TIMESTAMP(@hoy, '07:50:00'), TIMESTAMP(@hoy, '08:15:00')),
(7, 5, 1, 4, 1, 2, 'Jr. Quillabamba 207', 1, 65.00, 45.00,
    'boleta', 'B001-000004', NULL, NULL, 1, 'FISE7845123', '43698521', 20.00,
    'en_ruta', 'pendiente', NULL, 'Usa vale FISE: pedir el vale y el DNI.', TIMESTAMP(@hoy, '08:00:00'), TIMESTAMP(@hoy, '08:15:00')),
-- Hoy: confirmado con ruta para mañana (sale del Almacén N°2, Av. 25 de Julio)
(8, 7, 2, 2, 2, 3, 'Av. 25 de Julio Mz. C Lt. 8', 2, 65.00, 130.00,
    'boleta', 'B001-000005', NULL, NULL, 0, NULL, NULL, 0.00,
    'confirmado', 'pendiente', NULL, NULL, TIMESTAMP(@hoy, '09:00:00'), TIMESTAMP(@hoy, '09:20:00')),
-- Hoy: confirmado, falta asignarle ruta (lo tomó Rosmery, lo despacha la sucursal)
(9, 10, 1, 1, 2, NULL, 'Av. Miguel Grau 512 (frente a la Plaza Grau)', 1, 70.00, 70.00,
    'boleta', 'B001-000006', NULL, NULL, 0, NULL, NULL, 0.00,
    'confirmado', 'pendiente', NULL, NULL, TIMESTAMP(@hoy, '09:30:00'), TIMESTAMP(@hoy, '09:35:00')),
-- Hoy: recién llamado, pendiente de confirmar
(10, 6, 2, 8, 2, NULL, 'Jr. Sambaray 140', 1, 235.00, 235.00,
    'boleta', 'B001-000007', NULL, NULL, 0, NULL, NULL, 0.00,
    'pendiente', 'pendiente', NULL, 'Llamar al llegar; portón azul.', TIMESTAMP(@hoy, '10:15:00'), TIMESTAMP(@hoy, '10:15:00'));

-- ------------------------------------------------------------
-- Entregas
-- ------------------------------------------------------------
INSERT INTO entregas (id, pedido_id, ruta_id, balones_entregados, balones_retornados, observaciones, created_at, updated_at) VALUES
(1, 1, 1, 1, 1, 'Pagó en efectivo.', TIMESTAMP(@d3, '10:05:00'), TIMESTAMP(@d3, '10:05:00')),
(2, 2, 1, 2, 2, 'Pagó la mitad con Yape; el resto el sábado.', TIMESTAMP(@d3, '11:00:00'), TIMESTAMP(@d3, '11:00:00')),
(3, 3, 1, 1, 0, 'No entregó el balón vacío: lo devuelve en el próximo pedido. Paga a fin de semana.', TIMESTAMP(@d3, '12:00:00'), TIMESTAMP(@d3, '12:00:00')),
(4, 5, 2, 1, 1, 'Pagó con Yape; envié la captura por WhatsApp a la oficina.', TIMESTAMP(@hoy, '08:40:00'), TIMESTAMP(@hoy, '08:40:00'));

-- ------------------------------------------------------------
-- Caja: cobros
-- ------------------------------------------------------------
INSERT INTO pagos (id, pedido_id, user_id, monto, metodo, captura, estado, verificado_por, observacion, created_at, updated_at) VALUES
(1, 1, @rep1, 70.00,  'efectivo', NULL, 'verificado',    @vend1, 'Cobro en la entrega', TIMESTAMP(@d3, '10:05:00'), TIMESTAMP(@d3, '13:00:00')),
(2, 2, @rep1, 250.00, 'yape',     NULL, 'verificado',    @vend1, 'Cobro en la entrega (50 %)', TIMESTAMP(@d3, '11:00:00'), TIMESTAMP(@d3, '13:05:00')),
(3, 5, @rep1, 70.00,  'yape',     NULL, 'por_verificar', NULL,  'Cobro en la entrega', TIMESTAMP(@hoy, '08:40:00'), TIMESTAMP(@hoy, '08:40:00'));

-- ------------------------------------------------------------
-- Movimientos de stock (kardex)
-- ------------------------------------------------------------
INSERT INTO movimientos_stock (balon_id, almacen_id, user_id, proveedor_id, pedido_id, tipo, estado_balon, cantidad, motivo, observacion, created_at, updated_at) VALUES
-- Compras (entran llenos)
(1, 1, @alm, 1, NULL, 'entrada', 'lleno', 120, 'compra', 'Compra #1', TIMESTAMP(@d30, '09:00:00'), TIMESTAMP(@d30, '09:00:00')),
(2, 1, @alm, 1, NULL, 'entrada', 'lleno', 150, 'compra', 'Compra #2', TIMESTAMP(@d30, '09:05:00'), TIMESTAMP(@d30, '09:05:00')),
(5, 1, @alm, 1, NULL, 'entrada', 'lleno',  20, 'compra', 'Compra #5', TIMESTAMP(@d30, '09:10:00'), TIMESTAMP(@d30, '09:10:00')),
(6, 1, @alm, 1, NULL, 'entrada', 'lleno',  15, 'compra', 'Compra #6', TIMESTAMP(@d30, '09:15:00'), TIMESTAMP(@d30, '09:15:00')),
(3, 1, @alm, 2, NULL, 'entrada', 'lleno',  80, 'compra', 'Compra #3', TIMESTAMP(@d30, '10:00:00'), TIMESTAMP(@d30, '10:00:00')),
(4, 1, @alm, 2, NULL, 'entrada', 'lleno', 120, 'compra', 'Compra #4', TIMESTAMP(@d30, '10:05:00'), TIMESTAMP(@d30, '10:05:00')),
(7, 1, @alm, 2, NULL, 'entrada', 'lleno',  10, 'compra', 'Compra #7', TIMESTAMP(@d30, '10:10:00'), TIMESTAMP(@d30, '10:10:00')),
(8, 1, @alm, 2, NULL, 'entrada', 'lleno',  12, 'compra', 'Compra #8', TIMESTAMP(@d30, '10:15:00'), TIMESTAMP(@d30, '10:15:00')),
(2, 2, @alm, 1, NULL, 'entrada', 'lleno',  60, 'compra', 'Compra #9', TIMESTAMP(@d30, '14:00:00'), TIMESTAMP(@d30, '14:00:00')),
(4, 2, @alm, 2, NULL, 'entrada', 'lleno',  50, 'compra', 'Compra #10', TIMESTAMP(@d30, '14:30:00'), TIMESTAMP(@d30, '14:30:00')),
(1, 2, @alm, 1, NULL, 'entrada', 'lleno',  60, 'compra', 'Compra #11', TIMESTAMP(@d30, '14:10:00'), TIMESTAMP(@d30, '14:10:00')),
(3, 2, @alm, 2, NULL, 'entrada', 'lleno',  40, 'compra', 'Compra #12', TIMESTAMP(@d30, '14:40:00'), TIMESTAMP(@d30, '14:40:00')),
(5, 2, @alm, 1, NULL, 'entrada', 'lleno',  10, 'compra', 'Compra #13', TIMESTAMP(@d30, '14:20:00'), TIMESTAMP(@d30, '14:20:00')),
(6, 2, @alm, 1, NULL, 'entrada', 'lleno',   8, 'compra', 'Compra #14', TIMESTAMP(@d30, '14:25:00'), TIMESTAMP(@d30, '14:25:00')),
(7, 2, @alm, 2, NULL, 'entrada', 'lleno',   6, 'compra', 'Compra #15', TIMESTAMP(@d30, '14:45:00'), TIMESTAMP(@d30, '14:45:00')),
(8, 2, @alm, 2, NULL, 'entrada', 'lleno',   6, 'compra', 'Compra #16', TIMESTAMP(@d30, '14:50:00'), TIMESTAMP(@d30, '14:50:00')),
-- Inventario inicial de envases vacíos
(1, 1, @alm, NULL, NULL, 'entrada', 'vacio', 30, 'ajuste', 'Inventario inicial de envases vacíos', TIMESTAMP(@d30, '16:00:00'), TIMESTAMP(@d30, '16:00:00')),
(2, 1, @alm, NULL, NULL, 'entrada', 'vacio', 40, 'ajuste', 'Inventario inicial de envases vacíos', TIMESTAMP(@d30, '16:00:00'), TIMESTAMP(@d30, '16:00:00')),
(3, 1, @alm, NULL, NULL, 'entrada', 'vacio', 20, 'ajuste', 'Inventario inicial de envases vacíos', TIMESTAMP(@d30, '16:00:00'), TIMESTAMP(@d30, '16:00:00')),
(4, 1, @alm, NULL, NULL, 'entrada', 'vacio', 25, 'ajuste', 'Inventario inicial de envases vacíos', TIMESTAMP(@d30, '16:00:00'), TIMESTAMP(@d30, '16:00:00')),
-- Dos balones llenos con válvula fallada pasan a mal estado
(2, 1, @alm, NULL, NULL, 'salida',  'lleno',      2, 'cambio_estado', 'Válvula con fuga', TIMESTAMP(@d10, '11:00:00'), TIMESTAMP(@d10, '11:00:00')),
(2, 1, @alm, NULL, NULL, 'entrada', 'mal_estado', 2, 'cambio_estado', 'Válvula con fuga', TIMESTAMP(@d10, '11:00:00'), TIMESTAMP(@d10, '11:00:00')),
-- Pedidos confirmados (salen llenos)
(1, 1, @vend1, NULL, 1, 'salida', 'lleno', 1, 'pedido', NULL, TIMESTAMP(@d3, '08:30:00'), TIMESTAMP(@d3, '08:30:00')),
(5, 1, @vend1, NULL, 2, 'salida', 'lleno', 2, 'pedido', NULL, TIMESTAMP(@d3, '08:31:00'), TIMESTAMP(@d3, '08:31:00')),
(7, 1, @vend1, NULL, 3, 'salida', 'lleno', 1, 'pedido', NULL, TIMESTAMP(@d3, '08:45:00'), TIMESTAMP(@d3, '08:45:00')),
(3, 1, @vend1, NULL, 5, 'salida', 'lleno', 1, 'pedido', NULL, TIMESTAMP(@hoy, '07:45:00'), TIMESTAMP(@hoy, '07:45:00')),
(6, 1, @vend1, NULL, 6, 'salida', 'lleno', 1, 'pedido', NULL, TIMESTAMP(@hoy, '07:55:00'), TIMESTAMP(@hoy, '07:55:00')),
(4, 1, @vend1, NULL, 7, 'salida', 'lleno', 1, 'pedido', NULL, TIMESTAMP(@hoy, '08:02:00'), TIMESTAMP(@hoy, '08:02:00')),
(2, 2, @vend2, NULL, 8, 'salida', 'lleno', 2, 'pedido', NULL, TIMESTAMP(@hoy, '09:10:00'), TIMESTAMP(@hoy, '09:10:00')),
(1, 2, @vend1, NULL, 9, 'salida', 'lleno', 1, 'pedido', NULL, TIMESTAMP(@hoy, '09:35:00'), TIMESTAMP(@hoy, '09:35:00')),
-- Vacíos que devolvieron los clientes al entregar
(1, 1, @rep1, NULL, 1, 'entrada', 'vacio', 1, 'devolucion', NULL, TIMESTAMP(@d3, '10:05:00'), TIMESTAMP(@d3, '10:05:00')),
(5, 1, @rep1, NULL, 2, 'entrada', 'vacio', 2, 'devolucion', NULL, TIMESTAMP(@d3, '11:00:00'), TIMESTAMP(@d3, '11:00:00')),
(3, 1, @rep1, NULL, 5, 'entrada', 'vacio', 1, 'devolucion', NULL, TIMESTAMP(@hoy, '08:40:00'), TIMESTAMP(@hoy, '08:40:00'));

-- ------------------------------------------------------------
-- Historial de las pollerías (hace 17 y 10 días), para que el sistema sepa qué suelen pedir:
--   Pollería Capital: 2 x 45 kg Solgas Premium · Pollería Wijama: 2 x 45 kg Mas Gas Standard
--   Casa de Yolanda (encargada de la Pollería Capital): 1 x 10 kg Solgas Standard
-- ------------------------------------------------------------
INSERT INTO rutas_entrega (id, numero_ruta, zona, almacen_id, ubicaciones_incluidas, ruta_sugerida, sugerida_por, sugerida_en, vehiculo_id, empleado_id, estado, fecha_inicio, fecha_fin, pedidos_planificados, pedidos_completados, created_at, updated_at) VALUES
(4, CONCAT('R-', DATE_FORMAT(@d17, '%Y%m%d'), '-Z2A'), 'Zona 2', 2, 'Jr. Vilcanota 122\nJr. Cahuide s/n',
    NULL, NULL, NULL, 3, 5, 'completada', TIMESTAMP(@d17, '09:00:00'), TIMESTAMP(@d17, '10:30:00'), 2, 2, TIMESTAMP(@d17, '08:40:00'), TIMESTAMP(@d17, '10:30:00')),
(5, CONCAT('R-', DATE_FORMAT(@d10, '%Y%m%d'), '-Z2A'), 'Zona 2', 2, 'Jr. Vilcanota 122\nJr. Cahuide s/n\nJr. Cahuide 230',
    NULL, NULL, NULL, 3, 5, 'completada', TIMESTAMP(@d10, '09:00:00'), TIMESTAMP(@d10, '11:00:00'), 3, 3, TIMESTAMP(@d10, '08:40:00'), TIMESTAMP(@d10, '11:00:00'));

INSERT INTO pedidos (id, cliente_id, empleado_id, balon_id, almacen_id, ruta_id, direccion_entrega, cantidad, precio_unitario, total,
    tipo_comprobante, numero_comprobante, ruc_factura, razon_social_factura, usa_fise, codigo_vale_fise, dni_beneficiario_fise, descuento,
    estado, estado_pago, fecha_compromiso_pago, comentario, created_at, updated_at) VALUES
(11, 11, 2, 5, 2, 4, 'Jr. Vilcanota 122', 2, 250.00, 500.00, 'factura', NULL, '20608451237', 'Pollería Capital E.I.R.L.', 0, NULL, NULL, 0.00,
    'entregado', 'pagado', NULL, NULL, TIMESTAMP(@d17, '08:10:00'), TIMESTAMP(@d17, '09:40:00')),
(12, 12, 2, 8, 2, 4, 'Jr. Cahuide s/n', 2, 235.00, 470.00, 'factura', NULL, '20609531478', 'Pollería Wijama S.R.L.', 0, NULL, NULL, 0.00,
    'entregado', 'pagado', NULL, NULL, TIMESTAMP(@d17, '08:25:00'), TIMESTAMP(@d17, '10:10:00')),
(13, 11, 2, 5, 2, 5, 'Jr. Vilcanota 122', 2, 250.00, 500.00, 'factura', NULL, '20608451237', 'Pollería Capital E.I.R.L.', 0, NULL, NULL, 0.00,
    'entregado', 'pagado', NULL, NULL, TIMESTAMP(@d10, '08:05:00'), TIMESTAMP(@d10, '09:30:00')),
(14, 12, 1, 8, 2, 5, 'Jr. Cahuide s/n', 2, 235.00, 470.00, 'factura', NULL, '20609531478', 'Pollería Wijama S.R.L.', 0, NULL, NULL, 0.00,
    'entregado', 'pagado', NULL, NULL, TIMESTAMP(@d10, '08:15:00'), TIMESTAMP(@d10, '10:00:00')),
(15, 13, 2, 2, 2, 5, 'Jr. Cahuide 230', 1, 65.00, 65.00, 'boleta', NULL, NULL, NULL, 0, NULL, NULL, 0.00,
    'entregado', 'pagado', NULL, 'Para su casa (no para la pollería).', TIMESTAMP(@d10, '08:30:00'), TIMESTAMP(@d10, '10:40:00'));

INSERT INTO entregas (pedido_id, ruta_id, balones_entregados, balones_retornados, observaciones, created_at, updated_at) VALUES
(11, 4, 2, 2, 'Pagó por transferencia.', TIMESTAMP(@d17, '09:40:00'), TIMESTAMP(@d17, '09:40:00')),
(12, 4, 2, 2, 'Pagó en efectivo.', TIMESTAMP(@d17, '10:10:00'), TIMESTAMP(@d17, '10:10:00')),
(13, 5, 2, 2, 'Pagó por transferencia.', TIMESTAMP(@d10, '09:30:00'), TIMESTAMP(@d10, '09:30:00')),
(14, 5, 2, 2, 'Pagó en efectivo.', TIMESTAMP(@d10, '10:00:00'), TIMESTAMP(@d10, '10:00:00')),
(15, 5, 1, 1, 'Pagó con Yape.', TIMESTAMP(@d10, '10:40:00'), TIMESTAMP(@d10, '10:40:00'));

INSERT INTO pagos (pedido_id, user_id, monto, metodo, captura, estado, verificado_por, observacion, created_at, updated_at) VALUES
(11, @rep2, 500.00, 'transferencia', NULL, 'verificado', @vend2, 'Cobro en la entrega', TIMESTAMP(@d17, '09:40:00'), TIMESTAMP(@d17, '12:00:00')),
(12, @rep2, 470.00, 'efectivo',      NULL, 'verificado', @vend2, 'Cobro en la entrega', TIMESTAMP(@d17, '10:10:00'), TIMESTAMP(@d17, '12:00:00')),
(13, @rep2, 500.00, 'transferencia', NULL, 'verificado', @vend2, 'Cobro en la entrega', TIMESTAMP(@d10, '09:30:00'), TIMESTAMP(@d10, '12:00:00')),
(14, @rep2, 470.00, 'efectivo',      NULL, 'verificado', @vend2, 'Cobro en la entrega', TIMESTAMP(@d10, '10:00:00'), TIMESTAMP(@d10, '12:00:00')),
(15, @rep2,  65.00, 'yape',          NULL, 'verificado', @vend2, 'Cobro en la entrega', TIMESTAMP(@d10, '10:40:00'), TIMESTAMP(@d10, '12:00:00'));

INSERT INTO movimientos_stock (balon_id, almacen_id, user_id, proveedor_id, pedido_id, tipo, estado_balon, cantidad, motivo, observacion, created_at, updated_at) VALUES
(5, 2, @vend2, NULL, 11, 'salida',  'lleno', 2, 'pedido',     NULL, TIMESTAMP(@d17, '08:20:00'), TIMESTAMP(@d17, '08:20:00')),
(8, 2, @vend2, NULL, 12, 'salida',  'lleno', 2, 'pedido',     NULL, TIMESTAMP(@d17, '08:30:00'), TIMESTAMP(@d17, '08:30:00')),
(5, 2, @rep2,  NULL, 11, 'entrada', 'vacio', 2, 'devolucion', NULL, TIMESTAMP(@d17, '09:40:00'), TIMESTAMP(@d17, '09:40:00')),
(8, 2, @rep2,  NULL, 12, 'entrada', 'vacio', 2, 'devolucion', NULL, TIMESTAMP(@d17, '10:10:00'), TIMESTAMP(@d17, '10:10:00')),
(5, 2, @vend2, NULL, 13, 'salida',  'lleno', 2, 'pedido',     NULL, TIMESTAMP(@d10, '08:10:00'), TIMESTAMP(@d10, '08:10:00')),
(8, 2, @vend1, NULL, 14, 'salida',  'lleno', 2, 'pedido',     NULL, TIMESTAMP(@d10, '08:20:00'), TIMESTAMP(@d10, '08:20:00')),
(2, 2, @vend2, NULL, 15, 'salida',  'lleno', 1, 'pedido',     NULL, TIMESTAMP(@d10, '08:35:00'), TIMESTAMP(@d10, '08:35:00')),
(5, 2, @rep2,  NULL, 13, 'entrada', 'vacio', 2, 'devolucion', NULL, TIMESTAMP(@d10, '09:30:00'), TIMESTAMP(@d10, '09:30:00')),
(8, 2, @rep2,  NULL, 14, 'entrada', 'vacio', 2, 'devolucion', NULL, TIMESTAMP(@d10, '10:00:00'), TIMESTAMP(@d10, '10:00:00')),
(2, 2, @rep2,  NULL, 15, 'entrada', 'vacio', 1, 'devolucion', NULL, TIMESTAMP(@d10, '10:40:00'), TIMESTAMP(@d10, '10:40:00'));

-- ------------------------------------------------------------
-- Stock actual: se calcula a partir de los movimientos (así el kardex cuadra)
-- ------------------------------------------------------------
INSERT INTO stock_balones (balon_id, almacen_id, stock_llenos, stock_vacios, stock_mantenimiento, stock_mal_estado, created_at, updated_at)
SELECT balon_id, almacen_id,
    SUM(CASE WHEN estado_balon = 'lleno'         THEN IF(tipo = 'salida', -cantidad, cantidad) ELSE 0 END),
    SUM(CASE WHEN estado_balon = 'vacio'         THEN IF(tipo = 'salida', -cantidad, cantidad) ELSE 0 END),
    SUM(CASE WHEN estado_balon = 'mantenimiento' THEN IF(tipo = 'salida', -cantidad, cantidad) ELSE 0 END),
    SUM(CASE WHEN estado_balon = 'mal_estado'    THEN IF(tipo = 'salida', -cantidad, cantidad) ELSE 0 END),
    NOW(), NOW()
FROM movimientos_stock
GROUP BY balon_id, almacen_id;

-- ------------------------------------------------------------
-- Vincular las cuentas de login con su ficha de empleado (y así con su sede).
-- Usa los correos del README; las cuentas de prueba del seeder también se vinculan.
-- ------------------------------------------------------------
UPDATE users SET empleado_id = 1 WHERE email IN ('rosmery@recepcion.distribuidora.pe', 'vendedora@distribuidora.pe', 'vendedora@distribuidora.test');
UPDATE users SET empleado_id = 2 WHERE email = 'milagros@recepcion.distribuidora.pe';
UPDATE users SET empleado_id = 3 WHERE email IN ('aurelio@repartidor.distribuidora.pe', 'repartidor@distribuidora.test');
UPDATE users SET empleado_id = 4 WHERE email = 'edwin@repartidor.distribuidora.pe';
UPDATE users SET empleado_id = 5 WHERE email = 'wilber@repartidor.distribuidora.pe';
UPDATE users SET empleado_id = 6 WHERE email = 'ronald@repartidor.distribuidora.pe';
UPDATE users SET empleado_id = 7 WHERE email IN ('jefferson@almacen.distribuidora.pe', 'almacenero@distribuidora.test');

-- Quién tomó cada pedido (cuenta de login de cada recepcionista, si existe)
UPDATE pedidos SET registrado_por = (SELECT MIN(id) FROM users WHERE email = 'rosmery@recepcion.distribuidora.pe') WHERE empleado_id = 1;
UPDATE pedidos SET registrado_por = (SELECT MIN(id) FROM users WHERE email = 'milagros@recepcion.distribuidora.pe') WHERE empleado_id = 2;

-- Numeración de boletas y facturas en orden de fecha (B001-000001, F001-000001...)
UPDATE pedidos SET numero_comprobante = NULL;
SET @b = 0;
UPDATE pedidos SET numero_comprobante = CONCAT('B001-', LPAD(@b := @b + 1, 6, '0')) WHERE tipo_comprobante = 'boleta' ORDER BY created_at, id;
SET @f = 0;
UPDATE pedidos SET numero_comprobante = CONCAT('F001-', LPAD(@f := @f + 1, 6, '0')) WHERE tipo_comprobante = 'factura' ORDER BY created_at, id;
