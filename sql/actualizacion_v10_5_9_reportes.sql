-- Sistema de Admisión IESTP - V10.5.9
-- Optimización de reportes institucionales. No elimina información.
SET @db := DATABASE();

SET @sql := IF(
  EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=@db AND table_name='auditoria' AND index_name='idx_auditoria_fecha'),
  'SELECT 1',
  'ALTER TABLE auditoria ADD INDEX idx_auditoria_fecha (fecha)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=@db AND table_name='usuarios' AND index_name='idx_usuarios_rol_estado'),
  'SELECT 1',
  'ALTER TABLE usuarios ADD INDEX idx_usuarios_rol_estado (id_rol, estado)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
