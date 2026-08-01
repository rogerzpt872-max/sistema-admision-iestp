<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carreras/eliminar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
soloAdministrador();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header(
        "Location: "
        . URL_BASE
        . "carreras/listar.php"
    );
    exit();
}

$pdo = Conexion::obtener();

$idCarrera = filter_input(
    INPUT_POST,
    "id_carrera",
    FILTER_VALIDATE_INT
);

if (!$idCarrera || $idCarrera <= 0) {
    $_SESSION["error"] =
        "La carrera seleccionada no es válida.";

    header(
        "Location: "
        . URL_BASE
        . "carreras/listar.php"
    );
    exit();
}

$tokenRecibido =
    (string) ($_POST["csrf_token"] ?? "");

$tokenSesion =
    (string) ($_SESSION["csrf_eliminar_carrera"] ?? "");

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
        . "carreras/listar.php"
    );
    exit();
}

try {

    $pdo->beginTransaction();

    $stmtCarrera = $pdo->prepare(
        "SELECT
            id_carrera,
            codigo,
            nombre
         FROM carreras
         WHERE id_carrera = ?
         FOR UPDATE"
    );

    $stmtCarrera->execute([
        $idCarrera
    ]);

    $carrera = $stmtCarrera->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$carrera) {
        throw new Exception(
            "La carrera seleccionada no existe."
        );
    }

    $stmtPostulantes = $pdo->prepare(
        "SELECT COUNT(*)
         FROM postulantes
         WHERE id_carrera = ?"
    );

    $stmtPostulantes->execute([
        $idCarrera
    ]);

    $totalPostulantes =
        (int) $stmtPostulantes->fetchColumn();

    if ($totalPostulantes > 0) {
        throw new Exception(
            "No se puede eliminar la carrera porque tiene "
            . $totalPostulantes
            . " postulante(s) registrado(s)."
        );
    }

    $stmtEliminar = $pdo->prepare(
        "DELETE FROM carreras
         WHERE id_carrera = ?"
    );

    $stmtEliminar->execute([
        $idCarrera
    ]);

    if ($stmtEliminar->rowCount() !== 1) {
        throw new Exception(
            "No fue posible eliminar la carrera."
        );
    }

    $pdo->commit();

    $_SESSION["csrf_eliminar_carrera"] =
        bin2hex(random_bytes(32));

    $_SESSION["mensaje"] =
        "Carrera eliminada correctamente.";

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Error al eliminar carrera: "
        . $error->getMessage()
    );

    if (
        $error instanceof PDOException
        && (string) $error->getCode() === "23000"
    ) {
        $_SESSION["error"] =
            "No se puede eliminar la carrera porque tiene registros relacionados.";
    } else {
        $_SESSION["error"] =
            $error instanceof PDOException
                ? "No se pudo eliminar la carrera. Intente nuevamente."
                : $error->getMessage();
    }
}

header(
    "Location: "
    . URL_BASE
    . "carreras/listar.php"
);

exit();