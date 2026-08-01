<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: consulta_notas.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/permisos.php";
require_once __DIR__ . "/config/conexion.php";

/*
|--------------------------------------------------------------------------
| Permisos
|--------------------------------------------------------------------------
*/

verificarSesion();
exigirPermiso("consultas.nota");

$pdo = Conexion::obtener();

$mensaje = "";
$datos = null;
$dni = "";

/*
|--------------------------------------------------------------------------
| Procesar consulta
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $dni = trim(
        $_POST["dni"] ?? ""
    );

    if (!preg_match('/^[0-9]{8}$/', $dni)) {

        $mensaje =
            "El DNI debe tener exactamente 8 dígitos.";

    } else {

        try {

            $sql = "SELECT
                        p.id_postulante,
                        p.codigo_postulante,
                        p.dni,
                        p.apellido_paterno,
                        p.apellido_materno,
                        p.nombres,
                        p.foto,
                        p.estado_postulacion,
                        c.codigo AS codigo_carrera,
                        c.nombre AS carrera,
                        e.puntaje,
                        e.resultado,
                        e.fecha_examen,
                        e.observaciones
                    FROM postulantes p
                    INNER JOIN carreras c
                        ON p.id_carrera = c.id_carrera
                    LEFT JOIN examenes e
                        ON e.id_examen = (
                            SELECT e2.id_examen
                            FROM examenes e2
                            WHERE e2.id_postulante = p.id_postulante
                            ORDER BY
                                e2.fecha_examen DESC,
                                e2.id_examen DESC
                            LIMIT 1
                        )
                    WHERE p.dni = ?
                      AND p.estado = 1
                    LIMIT 1";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $dni
            ]);

            $datos = $stmt->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$datos) {

                $mensaje =
                    "No existe información para ese DNI.";
            }

        } catch (PDOException $error) {

            error_log(
                "Error al consultar nota: "
                .
                $error->getMessage()
            );

            $mensaje =
                "No fue posible realizar la consulta.";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Preparar fotografía y datos
|--------------------------------------------------------------------------
*/

$rutaFoto =
    URL_BASE
    .
    "assets/img/sin_foto.png";

$nombreCompleto = "";

if ($datos) {

    $nombreCompleto = trim(
        $datos["apellido_paterno"]
        .
        " "
        .
        $datos["apellido_materno"]
        .
        ", "
        .
        $datos["nombres"]
    );

    if (!empty($datos["foto"])) {

        $nombreFoto = basename(
            (string) $datos["foto"]
        );

        $rutaFisica =
            __DIR__
            .
            "/fotos/"
            .
            $nombreFoto;

        if (is_file($rutaFisica)) {

            $rutaFoto =
                URL_BASE
                .
                "fotos/"
                .
                rawurlencode($nombreFoto);
        }
    }
}

require __DIR__ . "/includes/header.php";

?>

<div class="row justify-content-center">

    <div class="col-xl-10">

        <div class="card shadow">

            <div class="card-header bg-primary text-white">

                <h3 class="mb-0">

                    <i class="fa-solid fa-magnifying-glass-chart"></i>

                    Consulta de Resultados del Examen

                </h3>

            </div>

            <div class="card-body">

                <form
                    method="POST"
                    id="formConsultaNota"
                    autocomplete="off"
                >

                    <div class="row g-2">

                        <div class="col-md-9">

                            <label
                                for="dni"
                                class="form-label"
                            >

                                DNI del postulante

                            </label>

                            <input
                                type="text"
                                name="dni"
                                id="dni"
                                class="form-control"
                                maxlength="8"
                                minlength="8"
                                inputmode="numeric"
                                pattern="[0-9]{8}"
                                placeholder="Ingrese el DNI"
                                value="<?= htmlspecialchars($dni) ?>"
                                required
                            >

                        </div>

                        <div class="col-md-3 d-grid">

                            <label class="form-label d-none d-md-block">
                                &nbsp;
                            </label>

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >

                                <i class="fa-solid fa-magnifying-glass"></i>

                                Consultar

                            </button>

                        </div>

                    </div>

                </form>

                <?php if ($mensaje !== ""): ?>

                    <div class="alert alert-warning mt-3">

                        <i class="fa-solid fa-triangle-exclamation"></i>

                        <?= htmlspecialchars($mensaje) ?>

                    </div>

                <?php endif; ?>

                <?php if ($datos): ?>

                    <hr>

                    <div class="row mt-4">

                        <div class="col-md-4 text-center mb-4">

                            <img
                                src="<?= htmlspecialchars($rutaFoto) ?>"
                                alt="Fotografía del postulante"
                                class="img-thumbnail shadow"
                                style="
                                    width: 220px;
                                    height: 220px;
                                    object-fit: cover;
                                "
                                onerror="this.src='<?= URL_BASE ?>assets/img/sin_foto.png'"
                            >

                            <h5 class="mt-3 mb-1">

                                <?= htmlspecialchars($nombreCompleto) ?>

                            </h5>

                            <span class="text-muted">

                                <?= htmlspecialchars(
                                    $datos["codigo_postulante"]
                                    ?: "SIN CÓDIGO"
                                ) ?>

                            </span>

                        </div>

                        <div class="col-md-8">

                            <div class="table-responsive">

                                <table class="table table-bordered align-middle">

                                    <tr>

                                        <th width="35%">
                                            DNI
                                        </th>

                                        <td>
                                            <?= htmlspecialchars($datos["dni"]) ?>
                                        </td>

                                    </tr>

                                    <tr>

                                        <th>
                                            Postulante
                                        </th>

                                        <td>
                                            <?= htmlspecialchars($nombreCompleto) ?>
                                        </td>

                                    </tr>

                                    <tr>

                                        <th>
                                            Carrera
                                        </th>

                                        <td>

                                            <small class="text-muted">

                                                <?= htmlspecialchars(
                                                    $datos["codigo_carrera"]
                                                ) ?>

                                            </small>

                                            <br>

                                            <?= htmlspecialchars(
                                                $datos["carrera"]
                                            ) ?>

                                        </td>

                                    </tr>

                                    <tr>

                                        <th>
                                            Puntaje
                                        </th>

                                        <td>

                                            <?php if ($datos["puntaje"] !== null): ?>

                                                <strong class="fs-5">

                                                    <?= number_format(
                                                        (float) $datos["puntaje"],
                                                        2
                                                    ) ?>

                                                </strong>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    Sin registrar
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                    <tr>

                                        <th>
                                            Resultado
                                        </th>

                                        <td>

                                            <?php

                                            $resultado = strtoupper(
                                                trim(
                                                    (string) (
                                                        $datos["resultado"]
                                                        ?? "PENDIENTE"
                                                    )
                                                )
                                            );

                                            if ($resultado === "APROBADO") {

                                                $claseResultado =
                                                    "bg-success";

                                            } elseif ($resultado === "DESAPROBADO") {

                                                $claseResultado =
                                                    "bg-danger";

                                            } else {

                                                $resultado =
                                                    "PENDIENTE";

                                                $claseResultado =
                                                    "bg-warning text-dark";
                                            }

                                            ?>

                                            <span
                                                class="badge <?= $claseResultado ?> fs-6"
                                            >

                                                <?= htmlspecialchars($resultado) ?>

                                            </span>

                                        </td>

                                    </tr>

                                    <tr>

                                        <th>
                                            Estado de postulación
                                        </th>

                                        <td>

                                            <?php

                                            $estadoPostulacion = strtoupper(
                                                trim(
                                                    (string) (
                                                        $datos["estado_postulacion"]
                                                        ?? "REGISTRADO"
                                                    )
                                                )
                                            );

                                            if ($estadoPostulacion === "ADMITIDO") {

                                                $claseEstado =
                                                    "bg-success";

                                            } elseif ($estadoPostulacion === "NO ADMITIDO") {

                                                $claseEstado =
                                                    "bg-danger";

                                            } elseif ($estadoPostulacion === "EVALUADO") {

                                                $claseEstado =
                                                    "bg-warning text-dark";

                                            } else {

                                                $estadoPostulacion =
                                                    "REGISTRADO";

                                                $claseEstado =
                                                    "bg-primary";
                                            }

                                            ?>

                                            <span
                                                class="badge <?= $claseEstado ?>"
                                            >

                                                <?= htmlspecialchars(
                                                    $estadoPostulacion
                                                ) ?>

                                            </span>

                                        </td>

                                    </tr>

                                    <tr>

                                        <th>
                                            Fecha del examen
                                        </th>

                                        <td>

                                            <?= !empty($datos["fecha_examen"])
                                                ? date(
                                                    "d/m/Y",
                                                    strtotime(
                                                        $datos["fecha_examen"]
                                                    )
                                                )
                                                : "Sin registrar" ?>

                                        </td>

                                    </tr>

                                    <tr>

                                        <th>
                                            Observaciones
                                        </th>

                                        <td>

                                            <?= nl2br(
                                                htmlspecialchars(
                                                    $datos["observaciones"]
                                                    ?: "Sin observaciones"
                                                )
                                            ) ?>

                                        </td>

                                    </tr>

                                </table>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

                <hr>

                <div class="text-center mt-4">

                    <a
                        href="<?= URL_BASE ?>index.php"
                        class="btn btn-secondary"
                    >

                        <i class="fa-solid fa-house"></i>

                        Volver al inicio

                    </a>

                    <?php if ($datos): ?>

                        <button
                            type="button"
                            onclick="window.print();"
                            class="btn btn-primary"
                        >

                            <i class="fa-solid fa-print"></i>

                            Imprimir resultado

                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const campoDni =
            document.getElementById("dni");

        campoDni.addEventListener(
            "input",
            function () {

                this.value =
                    this.value
                        .replace(/\D/g, "")
                        .slice(0, 8);

            }
        );

        document
            .getElementById("formConsultaNota")
            .addEventListener(
                "submit",
                function (evento) {

                    if (
                        !/^[0-9]{8}$/.test(
                            campoDni.value.trim()
                        )
                    ) {

                        evento.preventDefault();

                        alert(
                            "El DNI debe tener exactamente 8 dígitos."
                        );

                        campoDni.focus();
                    }

                }
            );

    }
);

</script>

<?php require __DIR__ . "/includes/footer.php"; ?>
