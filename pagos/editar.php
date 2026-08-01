<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: pagos/editar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

administradorDocente();

$pdo = Conexion::obtener();

$idPago = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idPago || $idPago <= 0) {

    $_SESSION["error"] =
        "El pago seleccionado no es válido.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "pagos/estado.php"
    );

    exit();
}

try {

    $stmt = $pdo->prepare(
        "SELECT
            pa.id_pago,
            pa.id_postulante,
            pa.codigo_recibo,
            pa.monto,
            pa.metodo_pago,
            pa.numero_operacion,
            pa.observacion,
            pa.estado,
            pa.fecha_pago,
            p.dni,
            p.codigo_postulante,
            p.apellido_paterno,
            p.apellido_materno,
            p.nombres,
            c.codigo AS codigo_carrera,
            c.nombre AS carrera
         FROM pagos pa
         INNER JOIN postulantes p
            ON p.id_postulante = pa.id_postulante
         INNER JOIN carreras c
            ON c.id_carrera = p.id_carrera
         WHERE pa.id_pago = ?
         LIMIT 1"
    );

    $stmt->execute([
        $idPago
    ]);

    $pago = $stmt->fetch(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $error) {

    error_log(
        "Editar pago: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] =
        "No fue posible cargar el pago.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "pagos/estado.php"
    );

    exit();
}

if (!$pago) {

    $_SESSION["error"] =
        "El pago no existe.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "pagos/estado.php"
    );

    exit();
}

$nombreCompleto = trim(
    $pago["apellido_paterno"]
    .
    " "
    .
    $pago["apellido_materno"]
    .
    ", "
    .
    $pago["nombres"]
);

require_once __DIR__ . '/../config/csrf.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Editar pago
    </title>

    <link
        rel="stylesheet"
        href="<?= URL_BASE ?>assets/css/pagos-crud.css?v=<?= filemtime(__DIR__ . '/../assets/css/pagos-crud.css') ?>"
    >

</head>

<body>

<div class="crud-page">

    <header class="crud-header">

        <div>

            <div class="navigation-links">

                <a
                    href="<?= URL_BASE ?>pagos/estado.php"
                    class="back-link"
                >
                    ← Estado de pagos
                </a>

                <a
                    href="<?= URL_BASE ?>pagos/estado.php"
                    class="back-link"
                >
                    ← Estado de Pagos
                </a>

            </div>

            <h1>
                Editar pago
            </h1>

            <p>
                Actualice los datos del comprobante seleccionado.
            </p>

        </div>

    </header>

    <section class="crud-card">

        <div class="applicant-summary">

            <div>

                <span>
                    Postulante
                </span>

                <strong>
                    <?= htmlspecialchars($nombreCompleto) ?>
                </strong>

            </div>

            <div>

                <span>
                    DNI
                </span>

                <strong>
                    <?= htmlspecialchars($pago["dni"]) ?>
                </strong>

            </div>

            <div>

                <span>
                    Carrera
                </span>

                <strong>
                    <?= htmlspecialchars($pago["codigo_carrera"]) ?>
                </strong>

            </div>

            <div>

                <span>
                    Recibo
                </span>

                <strong>
                    <?= htmlspecialchars($pago["codigo_recibo"]) ?>
                </strong>

            </div>

        </div>

        <form
            action="<?= URL_BASE ?>pagos/actualizar.php"
            method="POST"
            class="crud-form"
        >

            <input
                type="hidden"
                name="id_pago"
                value="<?= (int) $pago["id_pago"] ?>"
            >

            <div>

                <label for="monto">
                    Monto
                </label>

                <input
                    type="number"
                    name="monto"
                    id="monto"
                    min="0.01"
                    step="0.01"
                    value="<?= htmlspecialchars((string) $pago["monto"]) ?>"
                    required
                >

            </div>

            <div>

                <label for="metodo_pago">
                    Método de pago
                </label>

                <select
                    name="metodo_pago"
                    id="metodo_pago"
                    required
                >

                    <?php

                    $metodos = [
                        "EFECTIVO",
                        "TRANSFERENCIA",
                        "DEPOSITO",
                        "YAPE",
                        "PLIN"
                    ];

                    foreach ($metodos as $metodo):

                    ?>

                        <option
                            value="<?= $metodo ?>"
                            <?= $pago["metodo_pago"] === $metodo
                                ? "selected"
                                : "" ?>
                        >
                            <?= $metodo ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div>

                <label for="numero_operacion">
                    Número de operación
                </label>

                <input
                    type="text"
                    name="numero_operacion"
                    id="numero_operacion"
                    maxlength="100"
                    value="<?= htmlspecialchars($pago["numero_operacion"] ?? "") ?>"
                >

            </div>

            <div class="full-width">

                <label for="observacion">
                    Observación
                </label>

                <textarea
                    name="observacion"
                    id="observacion"
                    rows="4"
                    maxlength="500"
                ><?= htmlspecialchars($pago["observacion"] ?? "") ?></textarea>

            </div>

            <div class="form-actions full-width">

                <a
                    href="<?= URL_BASE ?>pagos/estado.php"
                    class="cancel-button"
                >
                    Cancelar
                </a>

                <button
                    type="submit"
                    class="save-button"
                >
                    Guardar cambios
                </button>

            </div>

        </form>

    </section>

</div>

<script>

const metodoPago =
    document.getElementById("metodo_pago");

const numeroOperacion =
    document.getElementById("numero_operacion");

function actualizarOperacion() {

    const efectivo =
        metodoPago.value === "EFECTIVO";

    numeroOperacion.required =
        !efectivo;

    if (efectivo) {
        numeroOperacion.removeAttribute("required");
    }
}

metodoPago.addEventListener(
    "change",
    actualizarOperacion
);

actualizarOperacion();

</script>

</body>
</html>
