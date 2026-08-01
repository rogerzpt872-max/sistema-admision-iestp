<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: pagos/actualizar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/csrf.php";
require_once __DIR__ . "/../config/auditoria.php";

administradorDocente();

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

$monto = filter_input(
    INPUT_POST,
    "monto",
    FILTER_VALIDATE_FLOAT
);

$metodoPago = strtoupper(
    trim(
        $_POST["metodo_pago"]
        ??
        ""
    )
);

$numeroOperacion = trim(
    $_POST["numero_operacion"]
    ??
    ""
);

$observacion = trim(
    $_POST["observacion"]
    ??
    ""
);

try {

    if (!$idPago || $idPago <= 0) {
        throw new Exception(
            "El pago seleccionado no es válido."
        );
    }

    if ($monto === false || $monto <= 0) {
        throw new Exception(
            "El monto debe ser mayor que cero."
        );
    }

    $metodosPermitidos = [
        "EFECTIVO",
        "TRANSFERENCIA",
        "DEPOSITO",
        "YAPE",
        "PLIN"
    ];

    if (
        !in_array(
            $metodoPago,
            $metodosPermitidos,
            true
        )
    ) {
        throw new Exception(
            "El método de pago no es válido."
        );
    }

    if (
        $metodoPago !== "EFECTIVO"
        &&
        $numeroOperacion === ""
    ) {
        throw new Exception(
            "Ingrese el número de operación."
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

    $estadoActual = $stmt->fetchColumn();

    if ($estadoActual === false) {
        throw new Exception(
            "El pago no existe."
        );
    }

    if ($estadoActual === "ANULADO") {
        throw new Exception(
            "No se puede modificar un pago anulado."
        );
    }

    $stmt = $pdo->prepare(
        "UPDATE pagos
         SET
            monto = :monto,
            metodo_pago = :metodo_pago,
            numero_operacion = :numero_operacion,
            observacion = :observacion
         WHERE id_pago = :id_pago"
    );

    $stmt->execute([
        ":monto" => $monto,
        ":metodo_pago" => $metodoPago,
        ":numero_operacion" =>
            $numeroOperacion !== ""
                ? $numeroOperacion
                : null,
        ":observacion" =>
            $observacion !== ""
                ? $observacion
                : null,
        ":id_pago" => $idPago
    ]);

    registrarAuditoria("ACTUALIZAR_PAGO", "Pagos", "Pago actualizado", (int) $idPago);

    $_SESSION["mensaje"] =
        "Pago actualizado correctamente.";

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
        "Actualizar pago: "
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
        "pagos/editar.php?id="
        .
        (int) $idPago
    );

    exit();
}
