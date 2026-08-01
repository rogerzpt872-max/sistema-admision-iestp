<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carrusel_login/guardar.php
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

$idCarrera = filter_input(
    INPUT_POST,
    "id_carrera",
    FILTER_VALIDATE_INT
);

$orden = filter_input(
    INPUT_POST,
    "orden",
    FILTER_VALIDATE_INT
);

$titulo = trim($_POST["titulo"] ?? "");
$descripcion = trim($_POST["descripcion"] ?? "");
$activo = isset($_POST["activo"]) ? 1 : 0;

try {

    if (!$idCarrera || $idCarrera <= 0) {
        throw new Exception("Seleccione una carrera válida.");
    }

    if (!$orden || $orden < 1) {
        throw new Exception("El orden no es válido.");
    }

    if (
        !isset($_FILES["imagen"])
        ||
        $_FILES["imagen"]["error"] !== UPLOAD_ERR_OK
    ) {
        throw new Exception("Seleccione una imagen.");
    }

    if ($_FILES["imagen"]["size"] > 3 * 1024 * 1024) {
        throw new Exception("La imagen supera los 3 MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES["imagen"]["tmp_name"]);

    $extensiones = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($extensiones[$mime])) {
        throw new Exception("El formato de imagen no es válido.");
    }

    $carpeta = __DIR__ . "/../uploads/carrusel";

    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0775, true);
    }

    $nombre =
        "carrera_"
        .
        $idCarrera
        .
        "_"
        .
        date("YmdHis")
        .
        "."
        .
        $extensiones[$mime];

    if (
        !move_uploaded_file(
            $_FILES["imagen"]["tmp_name"],
            $carpeta . "/" . $nombre
        )
    ) {
        throw new Exception("No fue posible guardar la imagen.");
    }

    $ruta = "uploads/carrusel/" . $nombre;

    $stmt = $pdo->prepare(
        "INSERT INTO carrusel_login (
            id_carrera,
            titulo,
            descripcion,
            imagen,
            orden,
            activo
         ) VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $idCarrera,
        $titulo !== "" ? $titulo : null,
        $descripcion !== "" ? $descripcion : null,
        $ruta,
        $orden,
        $activo
    ]);

    $_SESSION["mensaje"] =
        "Imagen agregada correctamente.";

} catch (Throwable $error) {

    error_log(
        "Guardar carrusel: "
        .
        $error->getMessage()
    );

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
