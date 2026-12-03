-- Barbería Contrapelo · Datos de ejemplo (TODO FICTICIO)
-- Teléfonos de la serie 600 000 0xx: marcadores de posición, no enviar mensajes reales.
-- Los nombres llevan «Ejemplo», «Prueba», «Ficticio»... para que se vea que son inventados.
--
-- Las contraseñas NO van aquí: instalar.php genera los hashes con password_hash().
-- Credenciales de demo (solo para pruebas en local):
--   admin  / demo1234   (Rafa, admin)
--   marina / demo1234   (Marina, barbero)
-- Si cargas este archivo a mano con mysql.exe, nadie podrá entrar al panel
-- hasta que ejecutes instalar.php o pongas un hash con password_hash().

USE barberia_contrapelo;

INSERT INTO servicios (nombre, descripcion, duracion_min, precio_cent, destacado, orden) VALUES
('Corte clásico',    'Tijera y máquina, lavado incluido',       30, 1400, 0, 1),
('Degradado',        'Fade a máquina con acabado a navaja',     40, 1600, 1, 2),
('Barba perfilada',  'Arreglo y perfilado con navaja',          20,  900, 0, 3),
('Corte + barba',    'Corte clásico o degradado y barba',       50, 2200, 0, 4),
('Rapado a máquina', 'Un solo número, todo igual',              15,  800, 0, 5),
('Afeitado a navaja','Toalla caliente y afeitado a contrapelo', 30, 1300, 0, 6);
INSERT INTO servicios (nombre, duracion_min, precio_cent, activo, orden) VALUES
('Tinte de barba', 30, 1200, 0, 7);

INSERT INTO barberos (nombre, especialidad, dias_trabajo, usuario, rol, orden) VALUES
('Rafa',   'Degradados y diseño', '2,3,4,5,6', 'admin',  'admin',   1),
('Marina', 'Barba y navaja',      '2,3,4,5',   'marina', 'barbero', 2),
('Toño',   'Corte clásico',       '3,4,5,6',   NULL,     'barbero', 3);

INSERT INTO horario (dia_semana, hora_inicio, hora_fin) VALUES
(2,'10:00','14:00'),(2,'17:00','20:30'),
(3,'10:00','14:00'),(3,'17:00','20:30'),
(4,'10:00','14:00'),(4,'17:00','20:30'),
(5,'10:00','14:00'),(5,'17:00','20:30'),
(6,'09:30','14:00');

INSERT INTO dias_cerrados (fecha, motivo) VALUES
('2026-12-08','Festivo'), ('2026-12-24','Nochebuena'), ('2026-12-25','Navidad');

INSERT INTO clientes (nombre, telefono, notas) VALUES
('Javi Ejemplo',    '34600000001', 'Degradado del 1, barba perfilada. No le gusta la cera.'),
('Pablo Prueba',    '34600000002', 'Raya a la izquierda marcada con navaja.'),
('Álvaro Ficticio', '34600000003', NULL),
('Sergio Demo',     '34600000004', 'Piel sensible: afeitado sin alcohol.'),
('Lucas Inventado', '34600000005', 'Viene con su hijo (corte infantil).');

INSERT INTO citas (cliente_id, barbero_id, servicio_id, inicio, fin, duracion_min, precio_cent, estado, nota_cliente, codigo, token) VALUES
(1,1,2,'2026-11-27 10:00','2026-11-27 10:40',40,1600,'hecha',NULL,'H3QW7P','0f1e2d3c4b5a69788796a5b4c3d2e1f0'),
(2,2,4,'2026-11-27 17:00','2026-11-27 17:50',50,2200,'hecha',NULL,'M8TZ2K','1a2b3c4d5e6f708192a3b4c5d6e7f809'),
(4,2,6,'2026-11-27 18:00','2026-11-27 18:30',30,1300,'no_presentado',NULL,'R4NB9X','2b3c4d5e6f708192a3b4c5d6e7f8091a'),
(1,1,2,'2026-12-03 10:00','2026-12-03 10:40',40,1600,'hecha',NULL,'K7M4QX','3c4d5e6f708192a3b4c5d6e7f8091a2b'),
(2,2,4,'2026-12-03 11:00','2026-12-03 11:50',50,2200,'hecha',NULL,'P2VC6J','4d5e6f708192a3b4c5d6e7f8091a2b3c'),
(5,3,1,'2026-12-03 17:30','2026-12-03 18:00',30,1400,'pendiente','Vengo con mi hijo','W9DF3T','5e6f708192a3b4c5d6e7f8091a2b3c4d'),
(3,1,2,'2026-12-03 18:15','2026-12-03 18:55',40,1600,'pendiente',NULL,'T6HJ4N','7a8b9c0d1e2f3a4b5c6d7e8f9a0b1c2d'),
(3,3,3,'2026-12-04 19:00','2026-12-04 19:20',20, 900,'cancelada',NULL,'Z5GH8N','6f708192a3b4c5d6e7f8091a2b3c4d5e'),
(1,1,2,'2026-12-05 10:00','2026-12-05 10:40',40,1600,'pendiente',NULL,'C3XP8R','8b9c0d1e2f3a4b5c6d7e8f9a0b1c2d3e'),
(5,3,1,'2026-12-05 11:00','2026-12-05 11:30',30,1400,'pendiente',NULL,'N5KW2V','9c0d1e2f3a4b5c6d7e8f9a0b1c2d3e4f');
UPDATE citas SET cancelada_por='cliente' WHERE codigo='Z5GH8N';
