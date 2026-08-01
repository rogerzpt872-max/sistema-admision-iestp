-- Actualización técnica V10 Enterprise Final
-- Ejecutar únicamente sobre una base existente.
USE bd_admision_iestp;

ALTER TABLE configuracion
    MODIFY orientacion_reportes VARCHAR(20) NOT NULL DEFAULT 'VERTICAL';

UPDATE configuracion
SET orientacion_reportes = CASE
    WHEN UPPER(TRIM(orientacion_reportes)) IN ('L','LANDSCAPE','HORIZONTAL') THEN 'HORIZONTAL'
    ELSE 'VERTICAL'
END;
