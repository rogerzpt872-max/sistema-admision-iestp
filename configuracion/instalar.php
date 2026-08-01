<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: configuracion/instalar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

$pdo = Conexion::obtener();

$columnasNuevas = [
    "lema_institucional" =>
        "VARCHAR(255) DEFAULT NULL",

    "presidente_admision" =>
        "VARCHAR(150) DEFAULT NULL",

    "secretario_academico" =>
        "VARCHAR(150) DEFAULT NULL",

    "firma_presidente" =>
        "VARCHAR(255) DEFAULT NULL",

    "fecha_examen" =>
        "DATE DEFAULT NULL",

    "hora_examen" =>
        "TIME DEFAULT NULL",

    "estado_proceso" =>
        "ENUM('ABIERTO','CERRADO','FINALIZADO') NOT NULL DEFAULT 'ABIERTO'",

    "vacantes_defecto" =>
        "INT NOT NULL DEFAULT 30",

    "texto_reverso_carnet" =>
        "VARCHAR(700) DEFAULT NULL",

    "pie_reportes" =>
        "VARCHAR(500) DEFAULT NULL",

    "texto_legal" =>
        "VARCHAR(700) DEFAULT NULL",

    "color_principal" =>
        "VARCHAR(7) NOT NULL DEFAULT '#0b478d'",

    "color_secundario" =>
        "VARCHAR(7) NOT NULL DEFAULT '#0d67e8'",

    "color_menu" =>
        "VARCHAR(7) NOT NULL DEFAULT '#062f63'",

    "monto_admision" =>
        "DECIMAL(10,2) NOT NULL DEFAULT 50.00",

    "moneda" =>
        "VARCHAR(5) NOT NULL DEFAULT 'PEN'",

    "serie_recibo" =>
        "VARCHAR(20) NOT NULL DEFAULT 'REC'",

    "responsable_caja" =>
        "VARCHAR(150) DEFAULT NULL",

    "metodos_pago" =>
        "VARCHAR(150) NOT NULL DEFAULT 'EFECTIVO,TRANSFERENCIA,DEPOSITO,YAPE,PLIN'",

    "permitir_pago_duplicado" =>
        "TINYINT(1) NOT NULL DEFAULT 0",

    "mostrar_firma_recibo" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "texto_comprobante" =>
        "VARCHAR(500) DEFAULT NULL",

    "puntaje_maximo" =>
        "DECIMAL(10,2) NOT NULL DEFAULT 20.00",

    "criterio_desempate" =>
        "VARCHAR(30) NOT NULL DEFAULT 'APELLIDOS'",

    "registros_pdf" =>
        "INT NOT NULL DEFAULT 40",

    "orientacion_reportes" =>
        "VARCHAR(20) NOT NULL DEFAULT 'VERTICAL'",

    "publicar_resultados" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "mostrar_ranking_general" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "ranking_por_carrera" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "estado_automatico_examen" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "duracion_sesion" =>
        "INT NOT NULL DEFAULT 60",

    "intentos_login" =>
        "INT NOT NULL DEFAULT 5",

    "minutos_bloqueo" =>
        "INT NOT NULL DEFAULT 15",

    "dias_cambio_clave" =>
        "INT NOT NULL DEFAULT 90",

    "auditoria_activa" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "mostrar_ultimo_acceso" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "correo_notificaciones" =>
        "VARCHAR(150) DEFAULT NULL",

    "alerta_sin_pago" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "alerta_sin_examen" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "alerta_vacantes_completas" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "alerta_proceso_cierre" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "modo_mantenimiento" =>
        "TINYINT(1) NOT NULL DEFAULT 0",

    "mensaje_mantenimiento" =>
        "VARCHAR(500) DEFAULT NULL",

    "registro_postulantes_activo" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "impresion_carnet_activa" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "consulta_publica_activa" =>
        "TINYINT(1) NOT NULL DEFAULT 1",

    "prefijo_postulante" =>
        "VARCHAR(30) NOT NULL DEFAULT 'ADM'",

    "correlativo_inicial" =>
        "INT NOT NULL DEFAULT 1",

    "fondo_login" =>
        "VARCHAR(255) DEFAULT NULL",

    "texto_bienvenida" =>
        "VARCHAR(200) DEFAULT NULL",

    "subtexto_bienvenida" =>
        "VARCHAR(500) DEFAULT NULL",

    "opacidad_fondo_login" =>
        "DECIMAL(3,2) NOT NULL DEFAULT 0.78"
];

try {

    $existentes = $pdo->query(
        "SHOW COLUMNS FROM configuracion"
    )->fetchAll(
        PDO::FETCH_COLUMN
    );

    $existentes = array_flip(
        $existentes
    );

    $agregadas = [];

    foreach (
        $columnasNuevas
        as $nombre => $definicion
    ) {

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

            $agregadas[] =
                $nombre;
        }
    }

    if ($agregadas) {

        $_SESSION["mensaje"] =
            "Configuración instalada. Columnas agregadas: "
            .
            implode(
                ", ",
                $agregadas
            )
            .
            ".";

    } else {

        $_SESSION["mensaje"] =
            "El módulo de configuración ya estaba instalado.";
    }

} catch (Throwable $error) {

    error_log(
        "Instalar configuración: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] =
        "No fue posible actualizar la tabla configuración: "
        .
        $error->getMessage();
}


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

} catch (Throwable $errorCarrusel) {

    error_log(
        "Instalar tabla carrusel_login: "
        .
        $errorCarrusel->getMessage()
    );
}

header(
    "Location: "
    .
    URL_BASE
    .
    "configuracion/index.php"
);

exit();
