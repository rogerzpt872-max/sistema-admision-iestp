<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/eliminar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

/*
|--------------------------------------------------------------------------
| Acceso exclusivo del Administrador
|--------------------------------------------------------------------------
*/

soloAdministrador();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    $_SESSION["error"] =
        "La solicitud para eliminar el postulante no es válida.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}


$token = (string) ($_POST["csrf_token"] ?? "");

if (
    empty($_SESSION["csrf_eliminar_postulante"])
    || !hash_equals(
        $_SESSION["csrf_eliminar_postulante"],
        $token
    )
) {
    $_SESSION["error"] = "El token de seguridad no es válido.";
    header("Location: ".URL_BASE."postulantes/listar.php");
    exit();
}

$pdo = Conexion::obtener();

/*
|--------------------------------------------------------------------------
| Validar ID
|--------------------------------------------------------------------------
*/

$idPostulante = filter_input(
    INPUT_POST,
    "id_postulante",
    FILTER_VALIDATE_INT
);

if (!$idPostulante || $idPostulante <= 0) {

    $_SESSION["error"] =
        "El postulante seleccionado no es válido.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}

try {

    /*
    |--------------------------------------------------------------------------
    | Verificar que el postulante exista
    |--------------------------------------------------------------------------
    */

    

    $stmtPostulante = $pdo->prepare(
        "SELECT
            id_postulante,
            codigo_postulante,
            dni,
            apellido_paterno,
            apellido_materno,
            nombres,
            estado
         FROM postulantes
         WHERE id_postulante = ?
         LIMIT 1
         FOR UPDATE"
    );

    $stmtPostulante->execute([
        $idPostulante
    ]);

    $postulante = $stmtPostulante->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$postulante) {

        throw new Exception(
            "El postulante seleccionado no existe."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Evitar repetir la desactivación
    |--------------------------------------------------------------------------
    */

    if ((int) $postulante["estado"] === 0) {

        throw new Exception(
            "El postulante ya se encuentra desactivado."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Eliminación lógica
    |--------------------------------------------------------------------------
    | No se borra físicamente para conservar exámenes, auditoría,
    | resultados, carnets y demás información relacionada.
    |--------------------------------------------------------------------------
    */

    $pdo->beginTransaction();

    $stmtDesactivar = $pdo->prepare(
        "UPDATE postulantes
         SET estado = 0
         WHERE id_postulante = ?
           AND estado = 1"
    );

    $stmtDesactivar->execute([
        $idPostulante
    ]);

    if ($stmtDesactivar->rowCount() !== 1) {

        throw new Exception(
            "No fue posible desactivar el postulante."
        );
    }

    $pdo->commit();

    $nombreCompleto = trim(
        $postulante["apellido_paterno"]
        .
        " "
        .
        $postulante["apellido_materno"]
        .
        ", "
        .
        $postulante["nombres"]
    );

    unset($_SESSION["csrf_eliminar_postulante"]);

    $_SESSION["mensaje"] =
        "El postulante "
        .
        $nombreCompleto
        .
        " fue desactivado correctamente.";

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Error al desactivar postulante "
        .
        $idPostulante
        .
        ": "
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
    "postulantes/listar.php"
);

exit();