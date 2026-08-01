USE bd_admision_iestp;

/* Roles profesionales */
INSERT IGNORE INTO roles (nombre, descripcion, estado) VALUES
('Director', 'Consulta indicadores, resultados y reportes institucionales.', 1),
('Secretaría', 'Registra y actualiza postulantes y genera constancias.', 1),
('Caja', 'Gestiona pagos, comprobantes y estados de pago.', 1),
('Docente de Admisión', 'Gestiona evaluaciones, resultados y actas.', 1),
('Consulta', 'Acceso de solo lectura a información autorizada.', 1);

/* Permisos complementarios */
INSERT IGNORE INTO permisos (codigo,nombre,descripcion) VALUES
('pagos.ver','Ver pagos','Permite consultar pagos.'),
('pagos.crear','Registrar pagos','Permite registrar pagos.'),
('pagos.editar','Editar pagos','Permite corregir datos de un pago.'),
('pagos.anular','Anular pagos','Permite anular pagos conservando historial.'),
('pagos.comprobante','Imprimir comprobantes','Permite generar comprobantes de pago.'),
('resultados.asignar_vacantes','Asignar vacantes','Permite procesar el cuadro de mérito.'),
('resultados.acta','Generar actas','Permite generar actas de resultados.'),
('configuracion.ver','Ver configuración','Permite consultar la configuración institucional.'),
('auditoria.exportar','Exportar auditoría','Permite exportar el historial de auditoría.');

CREATE TABLE IF NOT EXISTS pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    id_postulante INT NOT NULL,
    id_usuario INT DEFAULT NULL,
    codigo_recibo VARCHAR(40) NOT NULL UNIQUE,
    monto DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('EFECTIVO','TRANSFERENCIA','DEPOSITO','YAPE','PLIN') NOT NULL,
    numero_operacion VARCHAR(100) DEFAULT NULL,
    observacion VARCHAR(500) DEFAULT NULL,
    estado ENUM('PAGADO','ANULADO') NOT NULL DEFAULT 'PAGADO',
    fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pago_postulante FOREIGN KEY (id_postulante) REFERENCES postulantes(id_postulante) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pago_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_pago_postulante (id_postulante),
    INDEX idx_pago_estado (estado),
    INDEX idx_pago_fecha (fecha_pago)
) ENGINE=InnoDB;

/* Administrador: acceso total */
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p WHERE r.nombre='Administrador';

/* Director */
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Director' AND p.codigo IN ('dashboard.ver','carreras.ver','postulantes.ver','postulantes.buscar','resultados.ver','consultas.nota','reportes.ver','reportes.postulantes_pdf','reportes.postulantes_excel','reportes.resultados_pdf','reportes.resultados_excel','reportes.carreras_pdf','reportes.carreras_excel','pagos.ver','auditoria.ver');

/* Secretaría */
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Secretaría' AND p.codigo IN ('dashboard.ver','carreras.ver','postulantes.ver','postulantes.buscar','postulantes.crear','postulantes.editar','postulantes.carnet','carnets.ver','consultas.nota','reportes.ver','reportes.postulantes_pdf','reportes.postulantes_excel');

/* Caja */
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Caja' AND p.codigo IN ('dashboard.ver','postulantes.ver','postulantes.buscar','pagos.ver','pagos.crear','pagos.editar','pagos.anular','pagos.comprobante','reportes.ver');

/* Docente de Admisión */
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Docente de Admisión' AND p.codigo IN ('dashboard.ver','carreras.ver','postulantes.ver','postulantes.buscar','resultados.ver','resultados.crear','resultados.editar','resultados.asignar_vacantes','resultados.acta','consultas.nota','reportes.ver','reportes.resultados_pdf','reportes.resultados_excel');

/* Consulta */
INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Consulta' AND p.codigo IN ('dashboard.ver','carreras.ver','postulantes.ver','postulantes.buscar','resultados.ver','consultas.nota','reportes.ver');
