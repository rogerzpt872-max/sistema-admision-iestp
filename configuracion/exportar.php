<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: configuracion/exportar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

$pdo = Conexion::obtener();

$configuracion = $pdo->query(
    "SELECT *
     FROM configuracion
     ORDER BY id_configuracion
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);

if (!$configuracion) {
    exit("No existe configuración para exportar.");
}

unset(
    $configuracion["id_configuracion"]
);

$archivo =
    "configuracion_"
    .
    date("Y-m-d_H-i-s")
    .
    ".json";

header(
    "Content-Type: application/json; charset=UTF-8"
);

header(
    "Content-Disposition: attachment; filename=\""
    .
    $archivo
    .
    "\""
);

echo json_encode(
    $configuracion,
    JSON_PRETTY_PRINT
    |
    JSON_UNESCAPED_UNICODE
    |
    JSON_UNESCAPED_SLASHES
);
