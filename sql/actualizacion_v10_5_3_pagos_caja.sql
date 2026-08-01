-- V10.5.3 - Pagos y caja
USE bd_admision_iestp;
ALTER TABLE pagos ADD COLUMN IF NOT EXISTS serie VARCHAR(10) NOT NULL DEFAULT 'B001' AFTER id_usuario;
ALTER TABLE pagos ADD COLUMN IF NOT EXISTS numero_comprobante INT UNSIGNED DEFAULT NULL AFTER serie;
ALTER TABLE pagos ADD COLUMN IF NOT EXISTS tipo_comprobante ENUM('BOLETA','RECIBO') NOT NULL DEFAULT 'BOLETA' AFTER numero_comprobante;
SET @idx := (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='pagos' AND index_name='uq_pago_serie_numero');
SET @sql := IF(@idx=0,'ALTER TABLE pagos ADD UNIQUE KEY uq_pago_serie_numero (serie,numero_comprobante)','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
INSERT INTO permisos(codigo,nombre,descripcion)
SELECT 'caja.ver','Ver historial de caja','Permite consultar cierres y arqueos.' WHERE NOT EXISTS(SELECT 1 FROM permisos WHERE codigo='caja.ver');
INSERT INTO permisos(codigo,nombre,descripcion)
SELECT 'caja.cerrar','Cerrar caja','Permite registrar cierres y arqueos.' WHERE NOT EXISTS(SELECT 1 FROM permisos WHERE codigo='caja.cerrar');
INSERT IGNORE INTO rol_permisos(id_rol,id_permiso) SELECT 1,id_permiso FROM permisos WHERE codigo IN('caja.ver','caja.cerrar');
INSERT IGNORE INTO rol_permisos(id_rol,id_permiso) SELECT id_rol,(SELECT id_permiso FROM permisos WHERE codigo='caja.ver') FROM roles WHERE nombre IN('Caja','Director');
INSERT IGNORE INTO rol_permisos(id_rol,id_permiso) SELECT id_rol,(SELECT id_permiso FROM permisos WHERE codigo='caja.cerrar') FROM roles WHERE nombre='Caja';
