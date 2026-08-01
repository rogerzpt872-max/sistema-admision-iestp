<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carrusel_login/instalar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

$pdo = Conexion::obtener();

try {

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS carrusel_login (
            id_carrusel INT AUTO_INCREMENT PRIMARY KEY,
            id_carrera INT NOT NULL,
            titulo VARCHAR(180) DEFAULT NULL,
            descripcion VARCHAR(500) DEFAULT NULL,
            imagen VARCHAR(255) NOT NULL,
            orden INT NOT NULL DEFAULT 1,
            activo TINYINT(1) NOT NULL DEFAULT 1,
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
          COLLATE=utf8mb4_unicode_ci"
    );

    $columnas = [
        "aviso_login" =>
            "VARCHAR(500) DEFAULT NULL",

        "horario_atencion" =>
            "VARCHAR(200) DEFAULT NULL",

        "intervalo_carrusel" =>
            "INT NOT NULL DEFAULT 5000",

        "mostrar_carrusel_login" =>
            "TINYINT(1) NOT NULL DEFAULT 1",

        "mostrar_info_login" =>
            "TINYINT(1) NOT NULL DEFAULT 1"
    ];

    $existentes = $pdo->query(
        "SHOW COLUMNS FROM configuracion"
    )->fetchAll(PDO::FETCH_COLUMN);

    $existentes =
        array_flip($existentes);

    foreach ($columnas as $nombre => $definicion) {

        if (!isset($existentes[$nombre])) {

            $pdo->exec(
                "ALTER TABLE configuracion
                 ADD COLUMN `"
                .
                $nombre
                .
                "` "
                .
                $definicion
            );
        }
    }

    $_SESSION["mensaje"] =
        "Carrusel del login instalado correctamente.";

} catch (Throwable $error) {

    error_log(
        "Instalar carrusel: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] =
        "No fue posible instalar el carrusel: "
        .
        $error->getMessage();
}

header(
    "Location: "
    .
    URL_BASE
    .
    "carrusel_login/index.php"
);

exit();
