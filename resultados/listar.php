<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/listar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

function eResultado(string $texto): string
{
    return htmlspecialchars(
        $texto,
        ENT_QUOTES,
        "UTF-8"
    );
}

try {

    $totalEvaluados = (int) $pdo->query(
        "SELECT COUNT(*) FROM examenes"
    )->fetchColumn();

    $totalAprobados = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM examenes
         WHERE resultado = 'APROBADO'"
    )->fetchColumn();

    $totalDesaprobados = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM examenes
         WHERE resultado = 'DESAPROBADO'"
    )->fetchColumn();

    $totalPendientes = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM examenes
         WHERE resultado = 'PENDIENTE'"
    )->fetchColumn();

    $sql = "
        SELECT
            e.id_examen,
            e.puntaje,
            e.resultado,
            e.fecha_examen,
            e.observaciones,

            p.id_postulante,
            p.codigo_postulante,
            p.dni,
            p.apellido_paterno,
            p.apellido_materno,
            p.nombres,
            p.foto,
            p.estado_postulacion,

            c.codigo AS codigo_carrera,
            c.nombre AS carrera

        FROM examenes e

        INNER JOIN postulantes p
            ON e.id_postulante = p.id_postulante

        INNER JOIN carreras c
            ON p.id_carrera = c.id_carrera

        ORDER BY
            e.puntaje DESC,
            p.apellido_paterno ASC,
            p.apellido_materno ASC
    ";

    $resultados = $pdo
        ->query($sql)
        ->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Resultados del examen: "
        .
        $error->getMessage()
    );

    $totalEvaluados = 0;
    $totalAprobados = 0;
    $totalDesaprobados = 0;
    $totalPendientes = 0;
    $resultados = [];

    $_SESSION["error"] =
        "No fue posible cargar los resultados.";
}

include __DIR__ . "/../includes/header.php";

?>

<link
    rel="stylesheet"
    href="<?= URL_BASE ?>assets/css/resultados.css?v=<?= is_file(__DIR__ . '/../assets/css/resultados.css')
        ? filemtime(__DIR__ . '/../assets/css/resultados.css')
        : time() ?>"
>

<section class="results-page">

    <header class="results-header">

        <div class="results-title">

            <div class="results-title-icon">
                ▥
            </div>

            <div>

                <h1>
                    Resultados del Examen
                </h1>

                <p>
                    Consulta y administra los puntajes registrados.
                </p>

            </div>

        </div>

        <div class="results-stats">

            <article class="result-stat evaluated">

                <span class="stat-symbol">
                    ♟
                </span>

                <strong>
                    <?= $totalEvaluados ?>
                </strong>

                <small>
                    Evaluados
                </small>

            </article>

            <article class="result-stat approved">

                <span class="stat-symbol">
                    ✓
                </span>

                <strong>
                    <?= $totalAprobados ?>
                </strong>

                <small>
                    Aprobados
                </small>

            </article>

            <article class="result-stat failed">

                <span class="stat-symbol">
                    ×
                </span>

                <strong>
                    <?= $totalDesaprobados ?>
                </strong>

                <small>
                    Desaprobados
                </small>

            </article>

            <article class="result-stat pending">

                <span class="stat-symbol">
                    ◷
                </span>

                <strong>
                    <?= $totalPendientes ?>
                </strong>

                <small>
                    Pendientes
                </small>

            </article>

        </div>

    </header>

    <nav class="results-toolbar">

        <a
            href="<?= URL_BASE ?>resultados/reporte_excel.php"
            class="tool-button excel"
        >
            <span>▦</span>
            Descargar Excel
        </a>

        <a
            href="<?= URL_BASE ?>resultados/reporte_pdf.php"
            class="tool-button pdf"
            target="_blank"
        >
            <span>▧</span>
            Descargar PDF
        </a>

        <a
            href="<?= URL_BASE ?>resultados/constancia_general.php"
            class="tool-button certificate"
            target="_blank"
        >
            <span>▤</span>
            Constancia General
        </a>

        <a
            href="<?= URL_BASE ?>resultados/ranking.php"
            class="tool-button ranking"
        >
            <span>★</span>
            Ver Ranking
        </a>

        <a
            href="<?= URL_BASE ?>reportes_carreras/index.php"
            class="tool-button career-reports"
        >
            <span>◆</span>
            Reportes por Carrera
        </a>

        <?php if (tienePermiso("resultados.crear")): ?>

            <a
                href="<?= URL_BASE ?>resultados/registrar.php"
                class="tool-button new-result"
            >
                <span>＋</span>
                Nuevo Resultado
            </a>

        <?php endif; ?>

    </nav>

    <section class="results-table-panel">

        <div class="table-controls">

            <div class="entries-control">

                <label for="registrosPorPagina">
                    Mostrar
                </label>

                <select id="registrosPorPagina">

                    <option value="5">5</option>

                    <option
                        value="10"
                        selected
                    >
                        10
                    </option>

                    <option value="25">25</option>
                    <option value="50">50</option>

                </select>

                <span>
                    registros
                </span>

            </div>

            <div class="entries-control">

                <label for="filtroResultado">
                    Resultado
                </label>

                <select id="filtroResultado">

                    <option value="">
                        Todos
                    </option>

                    <option value="APROBADO">
                        APROBADO
                    </option>

                    <option value="DESAPROBADO">
                        DESAPROBADO
                    </option>

                    <option value="PENDIENTE">
                        PENDIENTE
                    </option>

                </select>

            </div>

            <div class="entries-control">

                <label for="filtroCarrera">
                    Carrera
                </label>

                <select id="filtroCarrera">

                    <option value="">
                        Todas
                    </option>

                </select>

            </div>

            <div class="search-control">

                <label for="buscarResultado">
                    Buscar:
                </label>

                <div class="search-box">

                    <input
                        type="search"
                        id="buscarResultado"
                        placeholder="DNI, código, nombre o carrera..."
                        autocomplete="off"
                    >

                    <span>
                        ⌕
                    </span>

                </div>

            </div>

            <button
                type="button"
                id="limpiarFiltrosResultados"
                class="tool-button"
            >
                <span>↺</span>
                Limpiar filtros
            </button>

        </div>

        <div class="results-table-wrap">

            <table
                class="results-table"
                id="tablaResultados"
            >

                <thead>

                    <tr>

                        <th>Foto</th>
                        <th>Código</th>
                        <th>DNI</th>
                        <th>Postulante</th>
                        <th>Carrera</th>
                        <th>Puntaje</th>
                        <th>Resultado</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th>Acciones</th>

                    </tr>

                </thead>

                <tbody>

                <?php foreach ($resultados as $fila): ?>

                    <?php

                    $fotoNombre =
                        $fila["dni"]
                        .
                        ".jpg";

                    $fotoFisica =
                        __DIR__
                        .
                        "/../fotos/"
                        .
                        $fotoNombre;

                    if (!is_file($fotoFisica)) {

                        $fotoNombre =
                            basename(
                                (string) (
                                    $fila["foto"]
                                    ??
                                    ""
                                )
                            );

                        $fotoFisica =
                            __DIR__
                            .
                            "/../fotos/"
                            .
                            $fotoNombre;
                    }

                    $rutaFoto = is_file($fotoFisica)
                        ? URL_BASE
                            .
                            "fotos/"
                            .
                            rawurlencode($fotoNombre)
                        : URL_BASE
                            .
                            "assets/img/sin_foto.png";

                    $nombreCompleto = trim(
                        $fila["apellido_paterno"]
                        .
                        " "
                        .
                        $fila["apellido_materno"]
                        .
                        ", "
                        .
                        $fila["nombres"]
                    );

                    $resultado =
                        strtoupper(
                            (string) $fila["resultado"]
                        );

                    $estado =
                        strtoupper(
                            (string) $fila["estado_postulacion"]
                        );

                    ?>

                    <tr
                        data-resultado="<?= eResultado($resultado) ?>"
                        data-carrera="<?= eResultado(
                            trim(
                                (string) $fila["codigo_carrera"]
                                . " - "
                                . (string) $fila["carrera"]
                            )
                        ) ?>"
                        data-search="<?= eResultado(
                            strtolower(
                                $fila["dni"]
                                .
                                " "
                                .
                                $fila["codigo_postulante"]
                                .
                                " "
                                .
                                $nombreCompleto
                                .
                                " "
                                .
                                $fila["codigo_carrera"]
                                .
                                " "
                                .
                                $fila["carrera"]
                            )
                        ) ?>"
                    >

                        <td class="photo-cell">

                            <img
                                src="<?= eResultado($rutaFoto) ?>"
                                alt="Foto de <?= eResultado($nombreCompleto) ?>"
                            >

                        </td>

                        <td>

                            <strong class="applicant-code">
                                <?= eResultado($fila["codigo_postulante"]) ?>
                            </strong>

                        </td>

                        <td>
                            <?= eResultado($fila["dni"]) ?>
                        </td>

                        <td>

                            <strong class="applicant-name">
                                <?= eResultado($nombreCompleto) ?>
                            </strong>

                        </td>

                        <td>

                            <strong class="career-code">
                                <?= eResultado($fila["codigo_carrera"]) ?>
                            </strong>

                            <span class="career-name">
                                <?= eResultado($fila["carrera"]) ?>
                            </span>

                        </td>

                        <td class="score-cell">

                            <?= number_format(
                                (float) $fila["puntaje"],
                                2
                            ) ?>

                        </td>

                        <td>

                            <span class="result-badge <?= strtolower($resultado) ?>">
                                <?= eResultado($resultado) ?>
                            </span>

                        </td>

                        <td>

                            <span class="admission-badge <?= strtolower(
                                str_replace(
                                    " ",
                                    "-",
                                    $estado
                                )
                            ) ?>">
                                <?= eResultado($estado) ?>
                            </span>

                        </td>

                        <td>

                            <?= !empty($fila["fecha_examen"])
                                ? date(
                                    "d/m/Y",
                                    strtotime(
                                        $fila["fecha_examen"]
                                    )
                                )
                                : "-"
                            ?>

                        </td>

                        <td>

                            <div class="row-actions">

                                <a
                                    href="<?= URL_BASE ?>postulantes/detalle.php?id=<?= (int) $fila["id_postulante"] ?>"
                                    class="row-action view"
                                    title="Ver postulante"
                                    aria-label="Ver postulante"
                                >
                                    ◉
                                </a>

                                <?php if (tienePermiso("resultados.editar")): ?>

                                    <a
                                        href="<?= URL_BASE ?>resultados/editar.php?id=<?= (int) $fila["id_examen"] ?>"
                                        class="row-action edit"
                                        title="Editar resultado"
                                        aria-label="Editar resultado"
                                    >
                                        ✎
                                    </a>

                                <?php endif; ?>

                                <?php if (tienePermiso("postulantes.carnet")): ?>

                                    <a
                                        href="<?= URL_BASE ?>carnets/carnet.php?id=<?= (int) $fila["id_postulante"] ?>"
                                        class="row-action carnet"
                                        title="Generar carnet"
                                        aria-label="Generar carnet"
                                        target="_blank"
                                    >
                                        ▤
                                    </a>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$resultados): ?>

                    <tr class="empty-row">

                        <td colspan="10">
                            No existen resultados registrados.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <footer class="table-footer">

            <p id="textoRegistros">
                Mostrando 0 registros
            </p>

            <div
                class="pagination"
                id="paginacionResultados"
            ></div>

        </footer>

    </section>

    <footer class="results-footer">

        © <?= date("Y") ?> IESTP Huancané -
        Sistema de Admisión. Todos los derechos reservados.

    </footer>

</section>

<?php
    $rutaJsResultados = __DIR__ . "/../assets/js/resultados.js";
    ?>

    <?php if (is_file($rutaJsResultados)): ?>

        <script
            src="<?= URL_BASE ?>assets/js/resultados.js?v=<?= filemtime($rutaJsResultados) ?>"
        ></script>

    <?php endif; ?>


<script>

document.addEventListener("DOMContentLoaded", function () {

    const tabla =
        document.getElementById("tablaResultados");

    const filtroResultado =
        document.getElementById("filtroResultado");

    const filtroCarrera =
        document.getElementById("filtroCarrera");

    const buscador =
        document.getElementById("buscarResultado");

    const botonLimpiar =
        document.getElementById("limpiarFiltrosResultados");

    if (!tabla) {
        return;
    }

    const filas =
        Array.from(
            tabla.querySelectorAll(
                "tbody tr:not(.empty-row)"
            )
        );

    if (filtroCarrera) {

        const carreras = new Set();

        filas.forEach(function (fila) {

            const carrera =
                (fila.dataset.carrera || "")
                    .trim();

            if (carrera !== "") {
                carreras.add(carrera);
            }
        });

        Array
            .from(carreras)
            .sort(function (a, b) {
                return a.localeCompare(
                    b,
                    "es",
                    {
                        sensitivity: "base"
                    }
                );
            })
            .forEach(function (carrera) {

                const opcion =
                    document.createElement("option");

                opcion.value = carrera;
                opcion.textContent = carrera;

                filtroCarrera.appendChild(opcion);
            });
    }

    function aplicarFiltros() {

        const texto =
            buscador
                ? buscador.value
                    .trim()
                    .toLowerCase()
                : "";

        const resultado =
            filtroResultado
                ? filtroResultado.value
                : "";

        const carrera =
            filtroCarrera
                ? filtroCarrera.value
                : "";

        let visibles = 0;

        filas.forEach(function (fila) {

            const coincideTexto =
                texto === ""
                || (
                    fila.dataset.search
                    || fila.textContent
                    || ""
                )
                    .toLowerCase()
                    .includes(texto);

            const coincideResultado =
                resultado === ""
                || (
                    fila.dataset.resultado
                    || ""
                ) === resultado;

            const coincideCarrera =
                carrera === ""
                || (
                    fila.dataset.carrera
                    || ""
                ) === carrera;

            const mostrar =
                coincideTexto
                && coincideResultado
                && coincideCarrera;

            fila.hidden = !mostrar;

            if (mostrar) {
                visibles++;
            }
        });

        const textoRegistros =
            document.getElementById(
                "textoRegistros"
            );

        if (textoRegistros) {
            textoRegistros.textContent =
                "Mostrando "
                + visibles
                + " de "
                + filas.length
                + " registros";
        }
    }

    [
        buscador,
        filtroResultado,
        filtroCarrera
    ].forEach(function (control) {

        if (!control) {
            return;
        }

        control.addEventListener(
            control.tagName === "INPUT"
                ? "input"
                : "change",
            aplicarFiltros
        );
    });

    if (botonLimpiar) {
        botonLimpiar.addEventListener(
            "click",
            function () {

                if (buscador) {
                    buscador.value = "";
                }

                if (filtroResultado) {
                    filtroResultado.value = "";
                }

                if (filtroCarrera) {
                    filtroCarrera.value = "";
                }

                aplicarFiltros();
            }
        );
    }

    aplicarFiltros();
});

</script>

<?php include __DIR__ . "/../includes/footer.php"; ?>