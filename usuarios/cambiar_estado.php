<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: usuarios/cambiar_estado.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/conexion.php";

soloAdministrador();

$pdo = Conexion::obtener();

$idUsuario = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

$estado = filter_input(
    INPUT_GET,
    "estado",
    FILTER_VALIDATE_INT
);

if (
    !$idUsuario
    ||
    !in_array($estado, [0, 1], true)
) {

    $_SESSION["error"] =
        "Los datos recibidos no son válidos.";

    header("Location: " . URL_BASE . "usuarios/listar.php");
    exit();
}

if (
    $idUsuario
    ===
    (int) ($_SESSION["id_usuario"] ?? 0)
) {

    $_SESSION["error"] =
        "No puede cambiar el estado de su propia cuenta.";

    header("Location: " . URL_BASE . "usuarios/listar.php");
    exit();
}

try {

    $stmtUsuario = $pdo->prepare(
        "SELECT
            id_usuario,
            nombre_completo,
            estado
         FROM usuarios
         WHERE id_usuario = ?
         LIMIT 1"
    );

    $stmtUsuario->execute([$idUsuario]);

    $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {

        throw new Exception(
            "El usuario seleccionado no existe."
        );
    }

    $pdo->beginTransaction();

    $stmtActualizar = $pdo->prepare(
        "UPDATE usuarios
         SET estado = ?
         WHERE id_usuario = ?"
    );

    $stmtActualizar->execute([
        $estado,
        $idUsuario
    ]);

    $pdo->commit();

    $_SESSION["mensaje"] =
        $estado === 1
            ? "El usuario fue activado correctamente."
            : "El usuario fue desactivado correctamente.";

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Error al cambiar estado del usuario: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] =
        $error->getMessage();
}

header("Location: " . URL_BASE . "usuarios/listar.php");
exit();