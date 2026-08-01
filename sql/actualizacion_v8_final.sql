USE bd_admision_iestp;

ALTER TABLE postulantes ADD COLUMN IF NOT EXISTS departamento VARCHAR(80) DEFAULT NULL AFTER direccion;
ALTER TABLE postulantes ADD COLUMN IF NOT EXISTS provincia VARCHAR(80) DEFAULT NULL AFTER departamento;
ALTER TABLE postulantes ADD COLUMN IF NOT EXISTS distrito VARCHAR(80) DEFAULT NULL AFTER provincia;
ALTER TABLE carreras ADD COLUMN IF NOT EXISTS color_carnet VARCHAR(7) NOT NULL DEFAULT '#0d6efd' AFTER vacantes;
ALTER TABLE pagos ADD COLUMN IF NOT EXISTS serie VARCHAR(10) NOT NULL DEFAULT 'B001' AFTER id_usuario;
ALTER TABLE pagos ADD COLUMN IF NOT EXISTS numero_comprobante INT UNSIGNED DEFAULT NULL AFTER serie;
ALTER TABLE pagos ADD COLUMN IF NOT EXISTS tipo_comprobante ENUM('BOLETA','RECIBO') NOT NULL DEFAULT 'BOLETA' AFTER numero_comprobante;
ALTER TABLE pagos ADD UNIQUE KEY IF NOT EXISTS uq_pago_serie_numero (serie, numero_comprobante);

CREATE TABLE IF NOT EXISTS recuperacion_password (
 id_recuperacion BIGINT AUTO_INCREMENT PRIMARY KEY,
 id_usuario INT NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 vence_en DATETIME NOT NULL,
 usado_en DATETIME DEFAULT NULL,
 ip_solicitud VARCHAR(45) DEFAULT NULL,
 fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_recuperacion_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
 INDEX idx_recuperacion_vence (vence_en)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cierres_caja (
 id_cierre BIGINT AUTO_INCREMENT PRIMARY KEY,
 id_usuario INT NOT NULL,
 fecha_caja DATE NOT NULL,
 monto_sistema DECIMAL(12,2) NOT NULL DEFAULT 0,
 monto_declarado DECIMAL(12,2) NOT NULL DEFAULT 0,
 diferencia DECIMAL(12,2) NOT NULL DEFAULT 0,
 observacion VARCHAR(500) DEFAULT NULL,
 estado ENUM('CERRADO','REABIERTO') NOT NULL DEFAULT 'CERRADO',
 fecha_cierre TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_cierre_fecha (fecha_caja),
 CONSTRAINT fk_cierre_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notificaciones (
 id_notificacion BIGINT AUTO_INCREMENT PRIMARY KEY,
 id_usuario INT DEFAULT NULL,
 id_rol INT DEFAULT NULL,
 titulo VARCHAR(150) NOT NULL,
 mensaje VARCHAR(500) NOT NULL,
 url VARCHAR(255) DEFAULT NULL,
 leida TINYINT(1) NOT NULL DEFAULT 0,
 fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_notificacion_usuario (id_usuario, leida),
 INDEX idx_notificacion_rol (id_rol, leida),
 CONSTRAINT fk_notificacion_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
 CONSTRAINT fk_notificacion_rol FOREIGN KEY (id_rol) REFERENCES roles(id_rol) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO permisos (codigo,nombre,descripcion) VALUES
('director.ver','Panel del Director','Ver indicadores institucionales'),
('caja.cerrar','Cerrar caja','Realizar cierre y arqueo diario'),
('reportes.avanzados','Reportes avanzados','Exportar PDF, Excel y Word con filtros');

INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p WHERE r.nombre='Administrador';
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p WHERE r.nombre='Director' AND p.codigo IN ('director.ver','reportes.avanzados');
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p WHERE r.nombre='Caja' AND p.codigo='caja.cerrar';
