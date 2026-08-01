/* V9.1 - Color de carnet por programa de estudios */
USE bd_admision_iestp;

SET @columna_existe := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'carreras'
      AND COLUMN_NAME = 'color_carnet'
);

SET @sql := IF(
    @columna_existe = 0,
    "ALTER TABLE carreras ADD COLUMN color_carnet CHAR(7) NOT NULL DEFAULT '#0D6EFD' AFTER descripcion",
    "SELECT 'La columna color_carnet ya existe'"
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE carreras SET color_carnet = '#198754' WHERE UPPER(codigo) IN ('ENF','ENFERMERIA');
UPDATE carreras SET color_carnet = '#0D6EFD' WHERE UPPER(codigo) IN ('APSTI','TI','SISTEMAS');
UPDATE carreras SET color_carnet = '#495057' WHERE UPPER(codigo) IN ('MPI','MECANICA');
UPDATE carreras SET color_carnet = '#6B8E23' WHERE UPPER(codigo) IN ('AGRO','PA');
UPDATE carreras SET color_carnet = '#FFC107' WHERE UPPER(codigo) IN ('CONT','CONTABILIDAD');
UPDATE carreras SET color_carnet = '#6F42C1' WHERE UPPER(codigo) IN ('ADM','ADMINISTRACION');
UPDATE carreras SET color_carnet = '#FD7E14' WHERE UPPER(codigo) IN ('IA','INDAL','ALIMENTARIA');
UPDATE carreras SET color_carnet = '#DC3545' WHERE UPPER(codigo) IN ('EI','ELECTRONICA');
