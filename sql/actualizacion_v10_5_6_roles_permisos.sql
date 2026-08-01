-- V10.5.6 - Roles y permisos
-- No elimina datos existentes.

INSERT INTO permisos (codigo,nombre,descripcion)
SELECT 'roles.ver','Ver roles','Permite consultar roles y permisos'
WHERE NOT EXISTS (SELECT 1 FROM permisos WHERE codigo='roles.ver');

INSERT INTO permisos (codigo,nombre,descripcion)
SELECT 'roles.editar','Editar roles','Permite crear roles y modificar sus permisos'
WHERE NOT EXISTS (SELECT 1 FROM permisos WHERE codigo='roles.editar');

INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso
FROM roles r
JOIN permisos p ON p.codigo IN ('roles.ver','roles.editar')
WHERE r.nombre='Administrador';

-- Garantiza que Administrador tenga todos los permisos registrados.
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Administrador';
