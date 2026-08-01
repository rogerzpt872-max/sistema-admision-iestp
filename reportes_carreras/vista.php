<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_carreras/vista.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/funciones.php";

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

$idCarrera = filter_input(
    INPUT_GET,
    "id_carrera",
    FILTER_VALIDATE_INT
);

if (!$idCarrera || $idCarrera <= 0) {

    $_SESSION["error"] =
        "La carrera seleccionada no es válida.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "reportes_carreras/index.php"
    );

    exit();
}

try {

    $datos = obtenerReporteCarrera(
        $pdo,
        $idCarrera
    );

    $carrera = $datos["carrera"];
    $filas = $datos["filas"];

} catch (Throwable $error) {

    error_log(
        "Vista ranking carrera: "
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
        "reportes_carreras/index.php"
    );

    exit();
}

include __DIR__ . "/../includes/header.php";

?>

<link
    rel="stylesheet"
    href="<?= URL_BASE ?>assets/css/reportes-carreras.css?v=<?= filemtime(__DIR__ . '/../assets/css/reportes-carreras.css') ?>"
>

<section class="career-ranking-page">

    <header class="career-reports-header">

        <div>

            <h1>
                Ranking
                <?= htmlspecialchars($carrera["codigo"]) ?>
            </h1>

            <p>
                <?= htmlspecialchars($carrera["nombre"]) ?>
            </p>

        </div>

        <div class="header-buttons">

            <a
                href="<?= URL_BASE ?>reportes_carreras/index.php"
                class="secondary-button"
            >
                ← Carreras
            </a>

            <a
                href="<?= URL_BASE ?>reportes_carreras/pdf.php?id_carrera=<?= (int) $idCarrera ?>"
                class="report-button pdf"
                target="_blank"
            >
                PDF
            </a>

            <a
                href="<?= URL_BASE ?>reportes_carreras/excel.php?id_carrera=<?= (int) $idCarrera ?>"
                class="report-button excel"
            >
                Excel
            </a>

        </div>

    </header>

    <div class="ranking-table-wrap">

        <table class="ranking-table">

            <thead>

                <tr>

                    <th>Puesto</th>
                    <th>Código</th>
                    <th>DNI</th>
                    <th>Postulante</th>
                    <th>Puntaje</th>
                    <th>Resultado</th>
                    <th>Estado</th>

                </tr>

            </thead>

            <tbody>

            <?php foreach ($filas as $fila): ?>

                <tr>

                    <td class="rank-position">
                        <?= (int) $fila["puesto"] ?>°
                    </td>

                    <td>
                        <?= htmlspecialchars($fila["codigo_postulante"]) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($fila["dni"]) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            trim(
                                $fila["apellido_paterno"]
                                .
                                " "
                                .
                                $fila["apellido_materno"]
                                .
                                ", "
                                .
                                $fila["nombres"]
                            )
                        ) ?>
                    </td>

                    <td class="rank-score">
                        <?= number_format(
                            (float) $fila["puntaje"],
                            2
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($fila["resultado"]) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($fila["estado_postulacion"]) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if (!$filas): ?>

                <tr>

                    <td
                        colspan="7"
                        class="empty-state"
                    >
                        No existen resultados para esta carrera.
                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<?php include __DIR__ . "/../includes/footer.php"; ?>
