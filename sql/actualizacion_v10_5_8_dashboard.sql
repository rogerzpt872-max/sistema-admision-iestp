-- ============================================================
-- Sistema de Admisión IESTP - Actualización V10.5.8
-- Dashboard ejecutivo y optimización de estadísticas
-- Este script no elimina información y puede ejecutarse varias veces.
-- ============================================================

SET @bd := DATABASE();

-- Índice para estadísticas por fecha de registro.
SET @sql := IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=@bd AND table_name='postulantes' AND index_name='idx_postulantes_fecha_estado'),
    'SELECT 1',
    'ALTER TABLE postulantes ADD INDEX idx_postulantes_fecha_estado (fecha_registro, estado)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Índice para estadísticas de estados por carrera.
SET @sql := IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=@bd AND table_name='postulantes' AND index_name='idx_postulantes_carrera_postulacion'),
    'SELECT 1',
    'ALTER TABLE postulantes ADD INDEX idx_postulantes_carrera_postulacion (id_carrera, estado_postulacion, estado)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Índice para recaudación diaria y mensual.
SET @sql := IF(
    NOT EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema=@bd AND table_name='pagos') OR
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=@bd AND table_name='pagos' AND index_name='idx_pagos_estado_fecha'),
    'SELECT 1',
    'ALTER TABLE pagos ADD INDEX idx_pagos_estado_fecha (estado, fecha_pago)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Permiso de visualización del dashboard (por compatibilidad).
INSERT INTO permisos (codigo, nombre, descripcion)
SELECT 'dashboard.ver', 'Ver dashboard', 'Permite consultar el dashboard ejecutivo.'
WHERE NOT EXISTS (SELECT 1 FROM permisos WHERE codigo='dashboard.ver');

-- El Administrador conserva todos los permisos.
INSERT IGNORE INTO rol_permisos (id_rol, id_permiso)
SELECT r.id_rol, p.id_permiso
FROM roles r
CROSS JOIN permisos p
WHERE r.nombre='Administrador';
