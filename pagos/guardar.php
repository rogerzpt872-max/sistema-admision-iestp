<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: pagos/guardar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/csrf.php";
require_once __DIR__ . "/../config/auditoria.php";

exigirPermiso("pagos.crear");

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

$idPostulante = filter_input(
    INPUT_POST,
    "id_postulante",
    FILTER_VALIDATE_INT
);

$monto = filter_input(
    INPUT_POST,
    "monto",
    FILTER_VALIDATE_FLOAT
);

$metodo = strtoupper(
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

    if (!$idPostulante) {
        throw new Exception(
            "El postulante no es válido."
        );
    }

    if (!$monto || $monto <= 0) {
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

    if (!in_array($metodo, $metodosPermitidos, true)) {
        throw new Exception(
            "El método de pago no es válido."
        );
    }

    if (
        $metodo !== "EFECTIVO"
        &&
        $numeroOperacion === ""
    ) {
        throw new Exception(
            "Ingrese el número de operación."
        );
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM pagos
         WHERE id_postulante = ?
           AND estado = 'PAGADO'"
    );

    $stmt->execute([
        $idPostulante
    ]);

    if ((int) $stmt->fetchColumn() > 0) {
        throw new Exception(
            "El postulante ya tiene un pago registrado."
        );
    }

    $serie = "B001";
    $pdo->beginTransaction();
    $stmtNumero = $pdo->prepare("SELECT COALESCE(MAX(numero_comprobante),0)+1 FROM pagos WHERE serie=? FOR UPDATE");
    $stmtNumero->execute([$serie]);
    $numeroComprobante = (int) $stmtNumero->fetchColumn();
    $codigoRecibo = $serie . "-" . str_pad((string)$numeroComprobante, 8, "0", STR_PAD_LEFT);

    $stmt = $pdo->prepare(
        "INSERT INTO pagos
        (
            id_postulante,
            id_usuario,
            serie,
            numero_comprobante,
            tipo_comprobante,
            codigo_recibo,
            monto,
            metodo_pago,
            numero_operacion,
            observacion,
            estado
        )
        VALUES
        (
            :id_postulante,
            :id_usuario,
            :serie,
            :numero_comprobante,
            'BOLETA',
            :codigo_recibo,
            :monto,
            :metodo_pago,
            :numero_operacion,
            :observacion,
            'PAGADO'
        )"
    );

    $stmt->execute([
        ":id_postulante" => $idPostulante,
        ":id_usuario" => $_SESSION["id_usuario"],
        ":serie" => $serie,
        ":numero_comprobante" => $numeroComprobante,
        ":codigo_recibo" => $codigoRecibo,
        ":monto" => $monto,
        ":metodo_pago" => $metodo,
        ":numero_operacion" =>
            $numeroOperacion !== ""
                ? $numeroOperacion
                : null,
        ":observacion" =>
            $observacion !== ""
                ? $observacion
                : null
    ]);

    $idPago = (int) $pdo->lastInsertId();
    $pdo->commit();
    registrarAuditoria("REGISTRAR", "Caja", "Pago $codigoRecibo registrado por S/ $monto", $idPago);

    $_SESSION["mensaje"] =
        "Pago registrado correctamente.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "pagos/comprobante.php?id="
        .
        $idPago
    );

    exit();

} catch (Throwable $error) {

    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    error_log(
        "Guardar pago: "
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
        "pagos/registrar.php"
    );

    exit();
}
