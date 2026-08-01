-- V10.5.7: permisos para respaldos y monitor
SET NAMES utf8mb4;

INSERT INTO permisos (codigo, nombre, modulo, descripcion, estado)
SELECT 'respaldos.ver', 'Ver respaldos', 'Respaldos', 'Consultar y descargar copias de seguridad', 1
WHERE NOT EXISTS (SELECT 1 FROM permisos WHERE codigo='respaldos.ver');

INSERT INTO permisos (codigo, nombre, modulo, descripcion, estado)
SELECT 'respaldos.crear', 'Crear respaldos', 'Respaldos', 'Generar copias de seguridad SQL', 1
WHERE NOT EXISTS (SELECT 1 FROM permisos WHERE codigo='respaldos.crear');

INSERT INTO permisos (codigo, nombre, modulo, descripcion, estado)
SELECT 'respaldos.eliminar', 'Eliminar respaldos', 'Respaldos', 'Eliminar copias de seguridad almacenadas', 1
WHERE NOT EXISTS (SELECT 1 FROM permisos WHERE codigo='respaldos.eliminar');

INSERT INTO permisos (codigo, nombre, modulo, descripcion, estado)
SELECT 'monitor.ver', 'Ver monitor', 'Administración', 'Consultar el estado técnico del servidor', 1
WHERE NOT EXISTS (SELECT 1 FROM permisos WHERE codigo='monitor.ver');

INSERT IGNORE INTO rol_permisos (id_rol, id_permiso)
SELECT r.id_rol, p.id_permiso
FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Administrador'
  AND p.codigo IN ('respaldos.ver','respaldos.crear','respaldos.eliminar','monitor.ver');

INSERT IGNORE INTO rol_permisos (id_rol, id_permiso)
SELECT r.id_rol, p.id_permiso
FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Director'
  AND p.codigo IN ('respaldos.ver','monitor.ver');
