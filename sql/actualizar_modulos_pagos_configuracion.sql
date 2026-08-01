USE bd_admision_iestp;

/* =========================================================
   MÓDULO DE PAGOS
========================================================= */

CREATE TABLE IF NOT EXISTS pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    id_postulante INT NOT NULL,
    id_usuario INT DEFAULT NULL,
    codigo_recibo VARCHAR(40) NOT NULL UNIQUE,
    monto DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM(
        'EFECTIVO',
        'TRANSFERENCIA',
        'DEPOSITO',
        'YAPE',
        'PLIN'
    ) NOT NULL,
    numero_operacion VARCHAR(100) DEFAULT NULL,
    observacion VARCHAR(500) DEFAULT NULL,
    estado ENUM(
        'PAGADO',
        'ANULADO'
    ) NOT NULL DEFAULT 'PAGADO',
    fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_pago_postulante
        FOREIGN KEY (id_postulante)
        REFERENCES postulantes(id_postulante)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_pago_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    INDEX idx_pago_postulante (id_postulante),
    INDEX idx_pago_estado (estado),
    INDEX idx_pago_fecha (fecha_pago)
) ENGINE=InnoDB;

/* =========================================================
   PERMISOS DE PAGOS
========================================================= */

INSERT IGNORE INTO permisos
(
    codigo,
    nombre,
    descripcion
)
VALUES
(
    'pagos.ver',
    'Ver pagos',
    'Permite consultar pagos.'
),
(
    'pagos.crear',
    'Registrar pagos',
    'Permite registrar pagos.'
),
(
    'pagos.anular',
    'Anular pagos',
    'Permite anular pagos.'
);

/* Administrador: todos los permisos de pagos */

INSERT IGNORE INTO rol_permisos
(
    id_rol,
    id_permiso
)
SELECT
    r.id_rol,
    p.id_permiso
FROM roles r
CROSS JOIN permisos p
WHERE r.nombre = 'Administrador'
  AND p.codigo IN (
      'pagos.ver',
      'pagos.crear',
      'pagos.anular'
  );

/* Docente: ver y registrar pagos */

INSERT IGNORE INTO rol_permisos
(
    id_rol,
    id_permiso
)
SELECT
    r.id_rol,
    p.id_permiso
FROM roles r
CROSS JOIN permisos p
WHERE r.nombre = 'Docente'
  AND p.codigo IN (
      'pagos.ver',
      'pagos.crear'
  );
