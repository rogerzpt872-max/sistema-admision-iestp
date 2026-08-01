USE bd_admision_iestp;

/* Agrega la columna necesaria para eliminación lógica.
   Puede ejecutarse más de una vez sin duplicarla. */
SET @existe_estado := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'postulantes'
      AND COLUMN_NAME = 'estado'
);

SET @sql_estado := IF(
    @existe_estado = 0,
    'ALTER TABLE postulantes ADD COLUMN estado TINYINT(1) NOT NULL DEFAULT 1 AFTER estado_postulacion, ADD INDEX idx_postulante_activo (estado)',
    'SELECT "La columna postulantes.estado ya existe" AS mensaje'
);

PREPARE stmt_estado FROM @sql_estado;
EXECUTE stmt_estado;
DEALLOCATE PREPARE stmt_estado;

UPDATE postulantes
SET estado = 1
WHERE estado IS NULL;
