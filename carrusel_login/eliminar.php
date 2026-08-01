<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carrusel_login/eliminar.php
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

try {

    $stmt = $pdo->prepare(
        "SELECT imagen
         FROM carrusel_login
         WHERE id_carrusel = ?
         LIMIT 1"
    );

    $stmt->execute([$id]);
    $registro = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($registro) {

        $stmt = $pdo->prepare(
            "DELETE FROM carrusel_login
             WHERE id_carrusel = ?"
        );

        $stmt->execute([$id]);

        $ruta =
            __DIR__
            .
            "/../"
            .
            $registro["imagen"];

        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }

    $_SESSION["mensaje"] =
        "Imagen eliminada correctamente.";

} catch (Throwable $error) {

    $_SESSION["error"] =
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
