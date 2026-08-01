-- V10.5.5 - Seguridad, sesiones y optimización
-- Puede ejecutarse sobre una base existente sin eliminar información.

SET @bd := DATABASE();

-- Valores seguros para parámetros administrativos.
UPDATE configuracion
SET duracion_sesion = CASE WHEN duracion_sesion BETWEEN 5 AND 1440 THEN duracion_sesion ELSE 30 END,
    intentos_login = CASE WHEN intentos_login BETWEEN 1 AND 20 THEN intentos_login ELSE 5 END,
    minutos_bloqueo = CASE WHEN minutos_bloqueo BETWEEN 1 AND 1440 THEN minutos_bloqueo ELSE 15 END,
    dias_cambio_clave = CASE WHEN dias_cambio_clave BETWEEN 1 AND 3650 THEN dias_cambio_clave ELSE 180 END;

-- Índices para autenticación y auditoría. Se crean solo cuando no existen.
SET @sql := IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@bd AND TABLE_NAME='usuarios' AND INDEX_NAME='idx_usuarios_usuario_estado'),
    'SELECT 1',
    'CREATE INDEX idx_usuarios_usuario_estado ON usuarios (usuario, estado)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@bd AND TABLE_NAME='usuarios' AND INDEX_NAME='idx_usuarios_bloqueo'),
    'SELECT 1',
    'CREATE INDEX idx_usuarios_bloqueo ON usuarios (bloqueado_hasta)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@bd AND TABLE_NAME='auditoria' AND INDEX_NAME='idx_auditoria_fecha_modulo'),
    'SELECT 1',
    'CREATE INDEX idx_auditoria_fecha_modulo ON auditoria (fecha, modulo)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@bd AND TABLE_NAME='auditoria' AND INDEX_NAME='idx_auditoria_usuario_fecha'),
    'SELECT 1',
    'CREATE INDEX idx_auditoria_usuario_fecha ON auditoria (id_usuario, fecha)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
