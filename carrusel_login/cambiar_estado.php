<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carrusel_login/cambiar_estado.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . URL_BASE . "carrusel_login/index.php");
    exit();
}

$pdo = Conexion::obtener();

$id = filter_input(
    INPUT_POST,
    "id_carrusel",
    FILTER_VALIDATE_INT
);

$stmt = $pdo->prepare(
    "UPDATE carrusel_login
     SET activo = IF(activo = 1, 0, 1)
     WHERE id_carrusel = ?"
);

$stmt->execute([$id]);

$_SESSION["mensaje"] =
    "Estado actualizado correctamente.";

header(
    "Location: "
    .
    URL_BASE
    .
    "carrusel_login/index.php"
);

exit();
