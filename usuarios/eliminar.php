<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: usuarios/eliminar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/conexion.php";

soloAdministrador();

$pdo = Conexion::obtener();

if (empty($_SESSION["csrf_eliminar_usuario"])) {
    $_SESSION["csrf_eliminar_usuario"] = bin2hex(random_bytes(32));
}


/*
|--------------------------------------------------------------------------
| Validar ID
|--------------------------------------------------------------------------
*/

$idUsuario = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idUsuario) {

    $_SESSION["error"] =
        "El usuario seleccionado no es válido.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "usuarios/listar.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Proteger cuenta actual
|--------------------------------------------------------------------------
*/

if (
    $idUsuario
    ===
    (int) (
        $_SESSION["id_usuario"]
        ?? 0
    )
) {

    $_SESSION["error"] =
        "No puede eliminar su propia cuenta.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "usuarios/listar.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Verificar usuario
|--------------------------------------------------------------------------
*/

try {

    $stmtUsuario = $pdo->prepare(
        "SELECT
            id_usuario,
            nombre_completo,
            usuario
         FROM usuarios
         WHERE id_usuario = ?
         LIMIT 1"
    );

    $stmtUsuario->execute([
        $idUsuario
    ]);

    $usuario = $stmtUsuario->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$usuario) {

        throw new Exception(
            "El usuario seleccionado no existe."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Eliminar usuario
    |--------------------------------------------------------------------------
    */

    $pdo->beginTransaction();

    $stmtEliminar = $pdo->prepare(
        "DELETE FROM usuarios
         WHERE id_usuario = ?"
    );

    $stmtEliminar->execute([
        $idUsuario
    ]);

    if ($stmtEliminar->rowCount() === 0) {

        throw new Exception(
            "No se pudo eliminar el usuario."
        );
    }

    $pdo->commit();

    $_SESSION["mensaje"] =
        "Usuario eliminado correctamente.";

} catch (PDOException $error) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Error SQL al eliminar usuario: "
        .
        $error->getMessage()
    );

    if (
        (string) $error->getCode()
        === "23000"
    ) {

        $_SESSION["error"] =
            "No se puede eliminar el usuario porque tiene registros relacionados. Desactívelo en lugar de eliminarlo.";

    } else {

        $_SESSION["error"] =
            "No se pudo eliminar el usuario.";
    }

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Error al eliminar usuario: "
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
    "usuarios/listar.php"
);

exit();