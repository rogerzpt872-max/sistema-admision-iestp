-- V10.5.2 - Optimización segura del módulo de admisión
USE bd_admision_iestp;

-- Crea índices únicamente cuando todavía no existen.
SET @sql = IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='postulantes' AND index_name='idx_postulantes_codigo')=0,
'ALTER TABLE postulantes ADD INDEX idx_postulantes_codigo (codigo_postulante)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='postulantes' AND index_name='idx_postulantes_carrera_estado')=0,
'ALTER TABLE postulantes ADD INDEX idx_postulantes_carrera_estado (id_carrera, estado_postulacion, estado)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='examenes' AND index_name='idx_examenes_postulante_fecha')=0,
'ALTER TABLE examenes ADD INDEX idx_examenes_postulante_fecha (id_postulante, fecha_examen)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='carreras' AND index_name='idx_carreras_estado_nombre')=0,
'ALTER TABLE carreras ADD INDEX idx_carreras_estado_nombre (estado, nombre)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
