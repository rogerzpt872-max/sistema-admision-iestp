<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carrusel_login/actualizar.php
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

$orden = filter_input(
    INPUT_POST,
    "orden",
    FILTER_VALIDATE_INT
);

$titulo = trim($_POST["titulo"] ?? "");
$descripcion = trim($_POST["descripcion"] ?? "");
$activo = isset($_POST["activo"]) ? 1 : 0;

try {

    $stmt = $pdo->prepare(
        "SELECT imagen
         FROM carrusel_login
         WHERE id_carrusel = ?
         LIMIT 1"
    );

    $stmt->execute([$id]);
    $actual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$actual) {
        throw new Exception("El registro no existe.");
    }

    $rutaImagen = $actual["imagen"];

    if (
        isset($_FILES["imagen"])
        &&
        $_FILES["imagen"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES["imagen"]["error"] !== UPLOAD_ERR_OK) {
            throw new Exception("No fue posible subir la imagen.");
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
            throw new Exception("El formato no es válido.");
        }

        $carpeta = __DIR__ . "/../uploads/carrusel";

        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0775, true);
        }

        $nombre =
            "carrera_"
            .
            $id
            .
            "_"
            .
            date("YmdHis")
            .
            "."
            .
            $extensiones[$mime];

        $destino = $carpeta . "/" . $nombre;

        if (
            !move_uploaded_file(
                $_FILES["imagen"]["tmp_name"],
                $destino
            )
        ) {
            throw new Exception("No fue posible guardar la imagen.");
        }

        $rutaAnterior =
            __DIR__
            .
            "/../"
            .
            $rutaImagen;

        if (is_file($rutaAnterior)) {
            @unlink($rutaAnterior);
        }

        $rutaImagen =
            "uploads/carrusel/"
            .
            $nombre;
    }

    $stmt = $pdo->prepare(
        "UPDATE carrusel_login
         SET
            titulo = ?,
            descripcion = ?,
            imagen = ?,
            orden = ?,
            activo = ?
         WHERE id_carrusel = ?"
    );

    $stmt->execute([
        $titulo !== "" ? $titulo : null,
        $descripcion !== "" ? $descripcion : null,
        $rutaImagen,
        $orden,
        $activo,
        $id
    ]);

    $_SESSION["mensaje"] =
        "Carrusel actualizado correctamente.";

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
