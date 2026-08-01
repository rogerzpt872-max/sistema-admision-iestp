-- Actualización V9.2: compatibilidad completa del cierre de caja
-- Ejecutar una sola vez en la base de datos bd_admision_iestp.

START TRANSACTION;

-- Evita más de un cierre para la misma fecha.
SET @existe_indice_fecha := (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'cierres_caja'
      AND index_name = 'uq_cierres_caja_fecha'
);
SET @sql_indice := IF(
    @existe_indice_fecha = 0,
    'ALTER TABLE cierres_caja ADD UNIQUE KEY uq_cierres_caja_fecha (fecha)',
    'SELECT 1'
);
PREPARE stmt_indice FROM @sql_indice;
EXECUTE stmt_indice;
DEALLOCATE PREPARE stmt_indice;

-- Añade el permiso de cierre de caja si todavía no existe.
INSERT INTO permisos (codigo, nombre, descripcion)
SELECT 'caja.cerrar', 'Cerrar caja', 'Permite registrar e imprimir el cierre y arqueo diario de caja.'
WHERE NOT EXISTS (
    SELECT 1 FROM permisos WHERE codigo = 'caja.cerrar'
);

-- Asigna el permiso a Administrador, Caja y Director.
INSERT IGNORE INTO rol_permisos (id_rol, id_permiso)
SELECT r.id_rol, p.id_permiso
FROM roles r
JOIN permisos p ON p.codigo = 'caja.cerrar'
WHERE r.nombre IN ('Administrador', 'Caja', 'Director');

COMMIT;
