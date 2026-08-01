<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carnets/imprimir.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/config.php";

verificarSesion();

$idPostulante = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idPostulante || $idPostulante <= 0) {

    $_SESSION["error"] =
        "El postulante seleccionado no es válido.";

    header(
        "Location: " .
        URL_BASE .
        "postulantes/listar.php"
    );

    exit();
}

$urlCarnet =
    URL_BASE .
    "carnets/carnet.php?id=" .
    $idPostulante .
    "&imprimir=1";

header("Location: " . $urlCarnet);

exit();