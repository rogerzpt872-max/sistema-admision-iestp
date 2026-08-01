<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: configuracion/guardar_carrusel.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header(
        "Location: "
        . URL_BASE
        . "configuracion/index.php#portada_login"
    );

    exit();
}

$pdo = Conexion::obtener();

$tokenRecibido =
    (string) ($_POST["csrf_token"] ?? "");

$tokenSesion =
    (string) ($_SESSION["csrf_configuracion"] ?? "");

if (
    $tokenRecibido === ""
    || $tokenSesion === ""
    || !hash_equals($tokenSesion, $tokenRecibido)
) {

    $_SESSION["error"] =
        "La sesión del formulario venció. Recargue la página e intente nuevamente.";

    header(
        "Location: "
        . URL_BASE
        . "configuracion/index.php#portada_login"
    );

    exit();
}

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

$descripcion = preg_replace(
    '/\s+/u',
    ' ',
    trim((string) ($_POST["descripcion"] ?? ""))
) ?? "";

$activo =
    isset($_POST["activo"])
        ? 1
        : 0;

$rutaNuevaFisica = "";
$rutaAnteriorPendiente = "";

function rutaCarruselFisicaSegura(
    string $rutaRelativa
): string {

    $rutaRelativa = trim($rutaRelativa);

    if ($rutaRelativa === "") {
        return "";
    }

    $rutaNormalizada = ltrim(
        str_replace("\\", "/", $rutaRelativa),
        "/"
    );

    if (
        str_contains($rutaNormalizada, "../")
        || str_contains($rutaNormalizada, "..\\")
    ) {
        return "";
    }

    $raizProyecto =
        realpath(__DIR__ . "/../");

    $rutaFisica =
        realpath(
            __DIR__
            . "/../"
            . $rutaNormalizada
        );

    if (
        $raizProyecto === false
        || $rutaFisica === false
        || !str_starts_with(
            $rutaFisica,
            $raizProyecto . DIRECTORY_SEPARATOR
        )
        || !is_file($rutaFisica)
    ) {
        return "";
    }

    return $rutaFisica;
}

try {

    if (!$idCarrera || $idCarrera <= 0) {
        throw new Exception(
            "La carrera seleccionada no es válida."
        );
    }

    if (
        $orden === false
        || $orden < 1
        || $orden > 999
    ) {
        $orden = 1;
    }

    if (mb_strlen($descripcion, "UTF-8") > 500) {
        throw new Exception(
            "La descripción no puede superar los 500 caracteres."
        );
    }

    $pdo->beginTransaction();

    $stmtCarrera = $pdo->prepare(
        "SELECT id_carrera
         FROM carreras
         WHERE id_carrera = ?
           AND estado = 1
         FOR UPDATE"
    );

    $stmtCarrera->execute([
        $idCarrera
    ]);

    if (!$stmtCarrera->fetchColumn()) {
        throw new Exception(
            "La carrera no existe o está inactiva."
        );
    }

    $stmtActual = $pdo->prepare(
        "SELECT
            id_carrusel,
            imagen
         FROM carrusel_login
         WHERE id_carrera = ?
         LIMIT 1
         FOR UPDATE"
    );

    $stmtActual->execute([
        $idCarrera
    ]);

    $actual = $stmtActual->fetch(
        PDO::FETCH_ASSOC
    ) ?: [];

    if (isset($_POST["eliminar"])) {

        if ($actual) {

            $stmtEliminar = $pdo->prepare(
                "DELETE FROM carrusel_login
                 WHERE id_carrusel = ?"
            );

            $stmtEliminar->execute([
                $actual["id_carrusel"]
            ]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new Exception(
                    "No fue posible eliminar la imagen del carrusel."
                );
            }

            $rutaAnteriorPendiente =
                rutaCarruselFisicaSegura(
                    (string) ($actual["imagen"] ?? "")
                );
        }

        $pdo->commit();

        if (
            $rutaAnteriorPendiente !== ""
            && is_file($rutaAnteriorPendiente)
        ) {
            @unlink($rutaAnteriorPendiente);
        }

        $_SESSION["csrf_configuracion"] =
            bin2hex(random_bytes(32));

        $_SESSION["mensaje"] =
            "Imagen eliminada correctamente.";

        header(
            "Location: "
            . URL_BASE
            . "configuracion/index.php#portada_login"
        );

        exit();
    }

    $rutaImagen =
        (string) ($actual["imagen"] ?? "");

    if (
        isset($_FILES["imagen"])
        && (
            $_FILES["imagen"]["error"]
            ?? UPLOAD_ERR_NO_FILE
        ) !== UPLOAD_ERR_NO_FILE
    ) {

        $errorSubida =
            (int) ($_FILES["imagen"]["error"] ?? UPLOAD_ERR_NO_FILE);

        if ($errorSubida !== UPLOAD_ERR_OK) {
            throw new Exception(
                "No fue posible subir la imagen."
            );
        }

        $archivoTemporal =
            (string) ($_FILES["imagen"]["tmp_name"] ?? "");

        if (
            $archivoTemporal === ""
            || !is_uploaded_file($archivoTemporal)
        ) {
            throw new Exception(
                "El archivo recibido no es válido."
            );
        }

        $tamano =
            (int) ($_FILES["imagen"]["size"] ?? 0);

        if (
            $tamano <= 0
            || $tamano > 3 * 1024 * 1024
        ) {
            throw new Exception(
                "La imagen debe pesar como máximo 3 MB."
            );
        }

        $finfo = new finfo(
            FILEINFO_MIME_TYPE
        );

        $mime = $finfo->file(
            $archivoTemporal
        );

        $extensiones = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (
            !is_string($mime)
            || !isset($extensiones[$mime])
        ) {
            throw new Exception(
                "El formato de imagen no es válido."
            );
        }

        $carpeta =
            __DIR__
            . "/../uploads/carrusel";

        if (
            !is_dir($carpeta)
            && !mkdir(
                $carpeta,
                0775,
                true
            )
        ) {
            throw new Exception(
                "No fue posible crear la carpeta del carrusel."
            );
        }

        if (!is_writable($carpeta)) {
            throw new Exception(
                "La carpeta del carrusel no tiene permisos de escritura."
            );
        }

        $nombre =
            "carrera_"
            . $idCarrera
            . "_"
            . bin2hex(random_bytes(8))
            . "."
            . $extensiones[$mime];

        $rutaNuevaFisica =
            $carpeta
            . DIRECTORY_SEPARATOR
            . $nombre;

        if (
            !move_uploaded_file(
                $archivoTemporal,
                $rutaNuevaFisica
            )
        ) {
            throw new Exception(
                "No fue posible guardar la imagen."
            );
        }

        if ($rutaImagen !== "") {
            $rutaAnteriorPendiente =
                rutaCarruselFisicaSegura(
                    $rutaImagen
                );
        }

        $rutaImagen =
            "uploads/carrusel/"
            . $nombre;
    }

    if ($rutaImagen === "") {
        throw new Exception(
            "Seleccione una imagen para la carrera."
        );
    }

    if ($actual) {

        $stmtGuardar = $pdo->prepare(
            "UPDATE carrusel_login
             SET
                titulo = NULL,
                descripcion = ?,
                imagen = ?,
                orden = ?,
                activo = ?
             WHERE id_carrusel = ?"
        );

        $stmtGuardar->execute([
            $descripcion !== ""
                ? $descripcion
                : null,
            $rutaImagen,
            $orden,
            $activo,
            $actual["id_carrusel"]
        ]);

    } else {

        $stmtGuardar = $pdo->prepare(
            "INSERT INTO carrusel_login
            (
                id_carrera,
                titulo,
                descripcion,
                imagen,
                orden,
                activo
            )
            VALUES
            (
                ?,
                NULL,
                ?,
                ?,
                ?,
                ?
            )"
        );

        $stmtGuardar->execute([
            $idCarrera,
            $descripcion !== ""
                ? $descripcion
                : null,
            $rutaImagen,
            $orden,
            $activo
        ]);
    }

    $pdo->commit();

    if (
        $rutaAnteriorPendiente !== ""
        && is_file($rutaAnteriorPendiente)
    ) {
        @unlink($rutaAnteriorPendiente);
    }

    $_SESSION["csrf_configuracion"] =
        bin2hex(random_bytes(32));

    $_SESSION["mensaje"] =
        "Carrusel actualizado correctamente.";

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (
        $rutaNuevaFisica !== ""
        && is_file($rutaNuevaFisica)
    ) {
        @unlink($rutaNuevaFisica);
    }

    error_log(
        "Configuración carrusel: "
        . $error->getMessage()
    );

    $_SESSION["error"] =
        $error instanceof PDOException
            ? "No fue posible actualizar el carrusel por un problema con la base de datos."
            : $error->getMessage();
}

header(
    "Location: "
    . URL_BASE
    . "configuracion/index.php#portada_login"
);

exit();