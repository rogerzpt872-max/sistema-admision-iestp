<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: pagos/eliminar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/csrf.php";
require_once __DIR__ . "/../config/auditoria.php";

soloAdministrador();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header(
        "Location: "
        .
        URL_BASE
        .
        "pagos/estado.php"
    );

    exit();
}

try { validarCsrf(); } catch (Throwable $e) { $_SESSION['error'] = $e->getMessage(); header('Location: ' . URL_BASE . 'pagos/estado.php'); exit; }

$pdo = Conexion::obtener();

$idPago = filter_input(
    INPUT_POST,
    "id_pago",
    FILTER_VALIDATE_INT
);

try {

    if (!$idPago || $idPago <= 0) {
        throw new Exception(
            "El pago seleccionado no es válido."
        );
    }

    $stmt = $pdo->prepare(
        "SELECT estado
         FROM pagos
         WHERE id_pago = ?
         LIMIT 1"
    );

    $stmt->execute([
        $idPago
    ]);

    $estado = $stmt->fetchColumn();

    if ($estado === false) {
        throw new Exception(
            "El pago no existe."
        );
    }

    if ($estado === "ANULADO") {
        throw new Exception(
            "El pago ya se encuentra anulado."
        );
    }

    $stmt = $pdo->prepare(
        "UPDATE pagos
         SET
            estado = 'ANULADO',
            observacion = CONCAT(
                COALESCE(observacion, ''),
                CASE
                    WHEN COALESCE(observacion, '') = ''
                    THEN ''
                    ELSE ' | '
                END,
                'Pago anulado el ',
                DATE_FORMAT(NOW(), '%d/%m/%Y %H:%i')
            )
         WHERE id_pago = ?"
    );

    $stmt->execute([
        $idPago
    ]);

    registrarAuditoria("ANULAR_PAGO", "Pagos", "Pago anulado", (int) $idPago);

    $_SESSION["mensaje"] =
        "Pago anulado correctamente.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "pagos/estado.php"
    );

    exit();

} catch (Throwable $error) {

    error_log(
        "Anular pago: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] =
        $error->getMessage();

    header(
        "Location: "
        .
        URL_BASE
        .
        "pagos/estado.php"
    );

    exit();
}
