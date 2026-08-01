CREATE DATABASE IF NOT EXISTS bd_admision_iestp
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE bd_admision_iestp;

CREATE TABLE carreras(
    id_carrera INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(10),
    nombre VARCHAR(100),
    descripcion TEXT,
    vacantes INT,
    estado TINYINT(1)
    
);

CREATE TABLE postulantes(
    id_postulante INT AUTO_INCREMENT PRIMARY KEY,
    dni VARCHAR(8) UNIQUE,
    apellidos VARCHAR(100),
    nombres VARCHAR(100),
    fecha_nac DATE,
    sexo ENUM('M','F'),
    email VARCHAR(120),
    celular VARCHAR(15),
    id_carrera INT,
    fecha_reg DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(id_carrera)
    REFERENCES carreras(id_carrera)
);

CREATE TABLE examenes(
    id_examen INT AUTO_INCREMENT PRIMARY KEY,
    id_postulante INT,
    puntaje DECIMAL(5,2),
    resultado ENUM('APROBADO','DESAPROBADO','PENDIENTE'),
    fecha_examen DATE,
    observaciones TEXT,
    FOREIGN KEY(id_postulante)
    REFERENCES postulantes(id_postulante)
);
INSERT INTO carreras(codigo,nombre,descripcion,vacantes) VALUES

('ET','Enfermeria tecnica',
'Instalaciones eléctricas',30),

('APSTI',
'Arquitectura de Plataformas y Servicios TI',
'Redes y sistemas',30),

('MPI',
'Mecánica de Producción Industrial',
'Maquinaria industrial',25),

('PA',
'Producción Agropecuaria',
'Gestión agrícola',25);