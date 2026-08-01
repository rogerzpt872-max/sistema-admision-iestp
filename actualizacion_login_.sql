-- =========================================================
-- ACTUALIZACIÓN LOGIN INSTITUCIONAL V7
-- Base de datos: bd_admision_iestp
-- No elimina registros existentes.
-- =========================================================

USE bd_admision_iestp;

CREATE TABLE IF NOT EXISTS carrusel_login (
    id_carrusel INT AUTO_INCREMENT PRIMARY KEY,
    id_carrera INT NOT NULL,
    titulo VARCHAR(180) DEFAULT NULL,
    descripcion VARCHAR(500) DEFAULT NULL,
    imagen VARCHAR(255) NOT NULL,
    orden INT NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    duracion VARCHAR(50) NOT NULL DEFAULT '3 años',
    modalidad VARCHAR(50) NOT NULL DEFAULT 'Presencial',
    turno VARCHAR(50) NOT NULL DEFAULT 'Diurno',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NULL DEFAULT NULL
        ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_carrusel_carrera (id_carrera),
    CONSTRAINT fk_carrusel_carrera
        FOREIGN KEY (id_carrera)
        REFERENCES carreras(id_carrera)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

ALTER TABLE carrusel_login
    ADD COLUMN IF NOT EXISTS duracion
        VARCHAR(50) NOT NULL DEFAULT '3 años',
    ADD COLUMN IF NOT EXISTS modalidad
        VARCHAR(50) NOT NULL DEFAULT 'Presencial',
    ADD COLUMN IF NOT EXISTS turno
        VARCHAR(50) NOT NULL DEFAULT 'Diurno';

ALTER TABLE configuracion
    ADD COLUMN IF NOT EXISTS fondo_login
        VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS texto_bienvenida
        VARCHAR(200) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS subtexto_bienvenida
        VARCHAR(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS opacidad_fondo_login
        DECIMAL(3,2) NOT NULL DEFAULT 0.74,
    ADD COLUMN IF NOT EXISTS intervalo_carrusel
        INT NOT NULL DEFAULT 5000,
    ADD COLUMN IF NOT EXISTS mostrar_carrusel_login
        TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS frase_login
        VARCHAR(400) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS autor_frase_login
        VARCHAR(150) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS correo_admision
        VARCHAR(150) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS facebook_url
        VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS instagram_url
        VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS youtube_url
        VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS tiktok_url
        VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS whatsapp_url
        VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS google_maps_url
        VARCHAR(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS prospecto_url
        VARCHAR(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS cronograma_url
        VARCHAR(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS resultados_url
        VARCHAR(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS mesa_partes_url
        VARCHAR(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS mostrar_enlaces_login
        TINYINT(1) NOT NULL DEFAULT 1;

UPDATE configuracion
SET
    texto_bienvenida = COALESCE(
        texto_bienvenida,
        'Ingrese sus credenciales para acceder al sistema'
    ),
    frase_login = COALESCE(
        frase_login,
        'La educación es el arma más poderosa que puedes usar para cambiar el mundo.'
    ),
    autor_frase_login = COALESCE(
        autor_frase_login,
        'Nelson Mandela'
    ),
    intervalo_carrusel = COALESCE(
        intervalo_carrusel,
        5000
    ),
    mostrar_carrusel_login = COALESCE(
        mostrar_carrusel_login,
        1
    ),
    mostrar_enlaces_login = COALESCE(
        mostrar_enlaces_login,
        1
    );
