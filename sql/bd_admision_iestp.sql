/* =========================================================
   SISTEMA DE GESTIÓN DE ADMISIÓN IESTP HUANCANÉ
   Base de datos principal
   Compatible con MySQL / MariaDB de XAMPP
========================================================= */

DROP DATABASE IF EXISTS bd_admision_iestp;

CREATE DATABASE bd_admision_iestp
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE bd_admision_iestp;


/* =========================================================
   1. TABLA DE ROLES
========================================================= */

CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(30) NOT NULL UNIQUE,
    descripcion VARCHAR(255) DEFAULT NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


/* =========================================================
   2. TABLA DE PERMISOS
========================================================= */

CREATE TABLE permisos (
    id_permiso INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(80) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;


/* =========================================================
   3. RELACIÓN ROLES - PERMISOS
========================================================= */

CREATE TABLE rol_permisos (
    id_rol INT NOT NULL,
    id_permiso INT NOT NULL,

    PRIMARY KEY (id_rol, id_permiso),

    CONSTRAINT fk_rol_permiso_rol
        FOREIGN KEY (id_rol)
        REFERENCES roles(id_rol)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_rol_permiso_permiso
        FOREIGN KEY (id_permiso)
        REFERENCES permisos(id_permiso)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;


/* =========================================================
   4. TABLA DE CARRERAS
========================================================= */

CREATE TABLE carreras (
    id_carrera INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    descripcion VARCHAR(255) DEFAULT NULL,
    color_carnet CHAR(7) NOT NULL DEFAULT '#0D6EFD',
    vacantes INT UNSIGNED NOT NULL DEFAULT 0,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_carrera_nombre (nombre),
    INDEX idx_carrera_estado (estado)
) ENGINE=InnoDB;


/* =========================================================
   5. TABLA DE POSTULANTES
========================================================= */

CREATE TABLE postulantes (
    id_postulante INT AUTO_INCREMENT PRIMARY KEY,
    codigo_postulante VARCHAR(30) UNIQUE DEFAULT NULL,
    dni CHAR(8) NOT NULL UNIQUE,
    apellido_paterno VARCHAR(80) NOT NULL,
    apellido_materno VARCHAR(80) NOT NULL,
    nombres VARCHAR(150) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    sexo ENUM('M', 'F') NOT NULL,
    correo VARCHAR(150) DEFAULT NULL,
    celular CHAR(9) DEFAULT NULL,
    direccion VARCHAR(255) DEFAULT NULL,
    id_carrera INT NOT NULL,
    foto VARCHAR(255) DEFAULT NULL,
    firma VARCHAR(255) DEFAULT NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1,

    estado_postulacion ENUM(
        'REGISTRADO',
        'EVALUADO',
        'ADMITIDO',
        'NO ADMITIDO'
    ) NOT NULL DEFAULT 'REGISTRADO',

    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_postulante_carrera
        FOREIGN KEY (id_carrera)
        REFERENCES carreras(id_carrera)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_postulante_dni (dni),
    INDEX idx_postulante_codigo (codigo_postulante),
    INDEX idx_postulante_carrera (id_carrera),
    INDEX idx_postulante_estado (estado_postulacion)
) ENGINE=InnoDB;


/* =========================================================
   6. TABLA DE USUARIOS
========================================================= */

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    id_rol INT NOT NULL,
    id_postulante INT DEFAULT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    correo VARCHAR(150) DEFAULT NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME DEFAULT NULL,
    ultimo_acceso DATETIME DEFAULT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_usuario_rol
        FOREIGN KEY (id_rol)
        REFERENCES roles(id_rol)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_usuario_postulante
        FOREIGN KEY (id_postulante)
        REFERENCES postulantes(id_postulante)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    INDEX idx_usuario_login (usuario),
    INDEX idx_usuario_rol (id_rol),
    INDEX idx_usuario_estado (estado)
) ENGINE=InnoDB;


/* =========================================================
   7. TABLA DE EXÁMENES Y RESULTADOS
========================================================= */

CREATE TABLE examenes (
    id_examen INT AUTO_INCREMENT PRIMARY KEY,
    id_postulante INT NOT NULL,
    puntaje DECIMAL(5,2) NOT NULL DEFAULT 0.00,

    resultado ENUM(
        'APROBADO',
        'DESAPROBADO',
        'PENDIENTE'
    ) NOT NULL DEFAULT 'PENDIENTE',

    fecha_examen DATE NOT NULL,
    observaciones TEXT DEFAULT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_examen_postulante
        UNIQUE (id_postulante),

    CONSTRAINT fk_examen_postulante
        FOREIGN KEY (id_postulante)
        REFERENCES postulantes(id_postulante)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    INDEX idx_examen_resultado (resultado),
    INDEX idx_examen_fecha (fecha_examen)
) ENGINE=InnoDB;


/* =========================================================
   8. TABLA PARA CONSULTA DNI DE DEMOSTRACIÓN
========================================================= */

CREATE TABLE personas_demo (
    dni CHAR(8) PRIMARY KEY,
    apellido_paterno VARCHAR(80) NOT NULL,
    apellido_materno VARCHAR(80) NOT NULL,
    nombres VARCHAR(150) NOT NULL,
    fecha_nacimiento DATE DEFAULT NULL,
    sexo ENUM('M', 'F') DEFAULT NULL
) ENGINE=InnoDB;


/* =========================================================
   9. TABLA DE AUDITORÍA
========================================================= */

CREATE TABLE auditoria (
    id_auditoria BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT DEFAULT NULL,
    usuario VARCHAR(50) DEFAULT NULL,
    modulo VARCHAR(100) NOT NULL,
    accion VARCHAR(100) NOT NULL,
    detalle TEXT DEFAULT NULL,
    direccion_ip VARCHAR(45) DEFAULT NULL,
    navegador VARCHAR(255) DEFAULT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_auditoria_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    INDEX idx_auditoria_usuario (id_usuario),
    INDEX idx_auditoria_modulo (modulo),
    INDEX idx_auditoria_fecha (fecha)
) ENGINE=InnoDB;


/* =========================================================
   10. CONFIGURACIÓN INSTITUCIONAL
========================================================= */

CREATE TABLE configuracion (
    id_configuracion INT AUTO_INCREMENT PRIMARY KEY,
    nombre_institucion VARCHAR(200) NOT NULL,
    nombre_sistema VARCHAR(200) NOT NULL,
    direccion VARCHAR(255) DEFAULT NULL,
    telefono VARCHAR(30) DEFAULT NULL,
    correo VARCHAR(150) DEFAULT NULL,
    pagina_web VARCHAR(150) DEFAULT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    nombre_director VARCHAR(150) DEFAULT NULL,
    firma_director VARCHAR(255) DEFAULT NULL,
    periodo_admision VARCHAR(20) DEFAULT NULL,
    puntaje_aprobatorio DECIMAL(5,2) NOT NULL DEFAULT 11.00
) ENGINE=InnoDB;


/* =========================================================
   INSERTAR ROLES
========================================================= */

INSERT INTO roles (nombre, descripcion)
VALUES
(
    'Administrador',
    'Acceso total a todos los módulos y configuraciones.'
),
(
    'Docente',
    'Puede registrar y editar postulantes y resultados, generar carnets y reportes.'
),
(
    'Usuario',
    'Acceso de consulta a postulantes y resultados, sin modificar información.'
);


/* =========================================================
   INSERTAR PERMISOS
========================================================= */

INSERT INTO permisos (codigo, nombre, descripcion)
VALUES
('dashboard.ver', 'Ver dashboard', 'Permite abrir el panel principal.'),

('usuarios.ver', 'Ver usuarios', 'Permite listar usuarios.'),
('usuarios.crear', 'Crear usuarios', 'Permite registrar usuarios.'),
('usuarios.editar', 'Editar usuarios', 'Permite modificar usuarios.'),
('usuarios.eliminar', 'Eliminar usuarios', 'Permite eliminar usuarios.'),

('carreras.ver', 'Ver carreras', 'Permite listar carreras.'),
('carreras.crear', 'Crear carreras', 'Permite registrar carreras.'),
('carreras.editar', 'Editar carreras', 'Permite modificar carreras.'),
('carreras.eliminar', 'Eliminar carreras', 'Permite eliminar carreras.'),

('postulantes.ver', 'Ver postulantes', 'Permite listar postulantes.'),
('postulantes.buscar', 'Buscar postulantes', 'Permite buscar postulantes.'),
('postulantes.crear', 'Crear postulantes', 'Permite registrar postulantes.'),
('postulantes.editar', 'Editar postulantes', 'Permite modificar postulantes.'),
('postulantes.eliminar', 'Eliminar postulantes', 'Permite eliminar postulantes.'),
('postulantes.carnet', 'Generar carnet', 'Permite generar e imprimir carnets.'),
('carnets.ver', 'Ver carnets', 'Permite consultar carnets.'),

('resultados.ver', 'Ver resultados', 'Permite listar resultados.'),
('resultados.crear', 'Crear resultados', 'Permite registrar resultados.'),
('resultados.editar', 'Editar resultados', 'Permite modificar resultados.'),
('resultados.eliminar', 'Eliminar resultados', 'Permite eliminar resultados.'),
('consultas.nota', 'Consultar notas', 'Permite consultar notas por DNI.'),

('reportes.ver', 'Ver reportes', 'Permite abrir el centro de reportes.'),
('reportes.postulantes_pdf', 'PDF de postulantes', 'Permite generar el PDF de postulantes.'),
('reportes.postulantes_excel', 'Excel de postulantes', 'Permite generar el Excel de postulantes.'),
('reportes.resultados_pdf', 'PDF de resultados', 'Permite generar el PDF de resultados.'),
('reportes.resultados_excel', 'Excel de resultados', 'Permite generar el Excel de resultados.'),
('reportes.carreras_pdf', 'PDF de carreras', 'Permite generar el PDF de carreras.'),
('reportes.carreras_excel', 'Excel de carreras', 'Permite generar el Excel de carreras.'),

('auditoria.ver', 'Ver auditoría', 'Permite consultar el historial del sistema.'),
('configuracion.editar', 'Editar configuración', 'Permite modificar los datos institucionales.');


/* =========================================================
   PERMISOS DEL ADMINISTRADOR
   Recibe todos los permisos
========================================================= */

INSERT INTO rol_permisos (id_rol, id_permiso)
SELECT
    (SELECT id_rol FROM roles WHERE nombre = 'Administrador'),
    id_permiso
FROM permisos;


/* =========================================================
   PERMISOS DEL DOCENTE DE ADMISIÓN
========================================================= */

INSERT INTO rol_permisos (id_rol, id_permiso)
SELECT
    (SELECT id_rol FROM roles WHERE nombre = 'Docente'),
    id_permiso
FROM permisos
WHERE codigo IN (
    'dashboard.ver',
    'carreras.ver',
    'postulantes.ver',
    'postulantes.buscar',
    'postulantes.crear',
    'postulantes.editar',
    'postulantes.carnet',
    'carnets.ver',
    'resultados.ver',
    'resultados.crear',
    'resultados.editar',
    'consultas.nota',
    'reportes.ver',
    'reportes.postulantes_pdf',
    'reportes.postulantes_excel',
    'reportes.resultados_pdf',
    'reportes.resultados_excel',
    'reportes.carreras_pdf',
    'reportes.carreras_excel'
);


/* =========================================================
   PERMISOS DEL USUARIO DE CONSULTA
========================================================= */

INSERT INTO rol_permisos (id_rol, id_permiso)
SELECT
    (SELECT id_rol FROM roles WHERE nombre = 'Usuario'),
    id_permiso
FROM permisos
WHERE codigo IN (
    'dashboard.ver',
    'postulantes.ver',
    'postulantes.buscar',
    'carnets.ver',
    'resultados.ver',
    'consultas.nota'
);


/* =========================================================
   CARRERAS INICIALES
========================================================= */

INSERT INTO carreras
(codigo, nombre, descripcion, color_carnet, vacantes)
VALUES
(
    'ENF',
    'Enfermería Técnica',
    'Programa de estudios de Enfermería Técnica.',
    '#198754',
    40
),
(
    'APSTI',
    'Arquitectura de Plataformas y Servicios de Tecnologías de Información',
    'Programa de estudios relacionado con sistemas, redes y desarrollo de software.',
    '#0D6EFD',
    40
),
(
    'MPI',
    'Mecanica de Produccion Industrial',
    'Programa de estudios de Mecanica de Produccion Industrial.',
    '#495057',
    35
),
(
    'AGRO',
    'Producción Agropecuaria',
    'Programa de estudios de Producción Agropecuaria.',
    '#6B8E23',
    35
);


/* =========================================================
   PERSONAS DE DEMOSTRACIÓN PARA CONSULTA DNI
========================================================= */

INSERT INTO personas_demo
(
    dni,
    apellido_paterno,
    apellido_materno,
    nombres,
    fecha_nacimiento,
    sexo
)
VALUES
(
    '74256381',
    'QUISPE',
    'MAMANI',
    'JUAN CARLOS',
    '2004-05-12',
    'M'
),
(
    '72547895',
    'CONDORI',
    'FLORES',
    'MARÍA ELENA',
    '2003-09-21',
    'F'
),
(
    '74859632',
    'MAMANI',
    'HUANCA',
    'LUIS ALBERTO',
    '2005-02-10',
    'M'
);


/* =========================================================
   CONFIGURACIÓN INSTITUCIONAL INICIAL
========================================================= */

INSERT INTO configuracion
(
    nombre_institucion,
    nombre_sistema,
    direccion,
    telefono,
    correo,
    pagina_web,
    logo,
    nombre_director,
    periodo_admision,
    puntaje_aprobatorio
)
VALUES
(
    'IESTP Huancané',
    'Sistema de Gestión de Admisión',
    'Huancané - Puno - Perú',
    '000000000',
    'admision@iestphuancane.edu.pe',
    'www.iestphuancane.edu.pe',
    'assets/img/logo.png',
    'Director General',
    '2026',
    11.00
);

/* =========================================================
   USUARIOS INICIALES
   Contraseñas: admin123 y 123456
========================================================= */

INSERT INTO usuarios
(id_rol, id_postulante, nombre_completo, usuario, password, correo, estado)
VALUES
((SELECT id_rol FROM roles WHERE nombre='Administrador'), NULL,
 'Administrador General', 'admin',
 '$2y$12$Pul2Q.HXuvlAsvyElP0nfefx1rlX4brI160yKgAHr6czDigO6YEzK',
 'admin@iestphuancane.edu.pe', 1),
((SELECT id_rol FROM roles WHERE nombre='Docente'), NULL,
 'Docente de Admisión 1', 'docente1',
 '$2y$12$36xlwe8STpJvmnoDd/x0RepvubV6ZjXDL9NSnzPNMQHvdx.BKy6Ye',
 'docente1@iestphuancane.edu.pe', 1),
((SELECT id_rol FROM roles WHERE nombre='Docente'), NULL,
 'Docente de Admisión 2', 'docente2',
 '$2y$12$36xlwe8STpJvmnoDd/x0RepvubV6ZjXDL9NSnzPNMQHvdx.BKy6Ye',
 'docente2@iestphuancane.edu.pe', 1),
((SELECT id_rol FROM roles WHERE nombre='Usuario'), NULL,
 'Usuario de Consulta', 'usuario',
 '$2y$12$36xlwe8STpJvmnoDd/x0RepvubV6ZjXDL9NSnzPNMQHvdx.BKy6Ye',
 'usuario@iestphuancane.edu.pe', 1);
