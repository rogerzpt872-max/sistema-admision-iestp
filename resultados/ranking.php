<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/ranking.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

/*
|--------------------------------------------------------------------------
| Obtener configuración institucional
|--------------------------------------------------------------------------
*/

$configuracion = $pdo->query("
    SELECT
        periodo_admision,
        puntaje_aprobatorio
    FROM configuracion
    ORDER BY id_configuracion ASC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$periodo = $configuracion["periodo_admision"] ?? date("Y");

$puntajeMinimo = isset($configuracion["puntaje_aprobatorio"])
    ? (float) $configuracion["puntaje_aprobatorio"]
    : (float) PUNTAJE_MINIMO;

/*
|--------------------------------------------------------------------------
| Carrera seleccionada
|--------------------------------------------------------------------------
*/

$idCarrera = filter_input(
    INPUT_GET,
    "id_carrera",
    FILTER_VALIDATE_INT
);

$idCarrera = $idCarrera ?: 0;

/*
|--------------------------------------------------------------------------
| Obtener carreras
|--------------------------------------------------------------------------
*/

$carreras = $pdo->query("
    SELECT
        id_carrera,
        codigo,
        nombre,
        vacantes
    FROM carreras
    WHERE estado = 1
    ORDER BY nombre ASC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Consultar resultados ordenados por carrera y puntaje
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        c.id_carrera,
        c.codigo AS codigo_carrera,
        c.nombre AS carrera,
        c.vacantes,

        p.id_postulante,
        p.codigo_postulante,
        p.dni,
        p.apellido_paterno,
        p.apellido_materno,
        p.nombres,
        p.estado_postulacion,

        e.id_examen,
        e.puntaje,
        e.resultado,
        e.fecha_examen

    FROM carreras c

    INNER JOIN postulantes p
        ON c.id_carrera = p.id_carrera

    INNER JOIN examenes e
        ON p.id_postulante = e.id_postulante

    WHERE c.estado = 1
";

$parametros = [];

if ($idCarrera > 0) {

    $sql .= " AND c.id_carrera = ? ";

    $parametros[] = $idCarrera;
}

$sql .= "
    ORDER BY
        c.nombre ASC,
        e.puntaje DESC,
        p.apellido_paterno ASC,
        p.apellido_materno ASC,
        p.nombres ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);

$filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Agrupar resultados por carrera
|--------------------------------------------------------------------------
*/

$rankingPorCarrera = [];

foreach ($filas as $fila) {

    $carreraId = (int) $fila["id_carrera"];

    if (!isset($rankingPorCarrera[$carreraId])) {

        $rankingPorCarrera[$carreraId] = [
            "codigo" => $fila["codigo_carrera"],
            "nombre" => $fila["carrera"],
            "vacantes" => (int) $fila["vacantes"],
            "postulantes" => []
        ];
    }

    $rankingPorCarrera[$carreraId]["postulantes"][] = $fila;
}

include __DIR__ . "/../includes/header.php";

?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

    <div>

        <h2 class="titulo-modulo mb-1">

            <i class="fa-solid fa-ranking-star"></i>

            Ranking de Admisión

        </h2>

        <p class="text-muted mb-0">

            Periodo <?= htmlspecialchars($periodo) ?> ·
            Puntaje mínimo:
            <?= number_format($puntajeMinimo, 2) ?>

        </p>

    </div>

    <div class="d-flex gap-2 flex-wrap">

        <a
            href="<?= URL_BASE ?>resultados/listar.php"
            class="btn btn-secondary">

            <i class="fa-solid fa-arrow-left"></i>

            Volver

        </a>

        <?php if (esAdministrador()) { ?>

            <form
                action="<?= URL_BASE ?>resultados/asignar_vacantes.php"
                method="POST"
                id="formAsignarVacantes">

                <button
                    type="submit"
                    class="btn btn-success">

                    <i class="fa-solid fa-wand-magic-sparkles"></i>

                    Asignar vacantes

                </button>

            </form>

        <?php } ?>

    </div>

</div>

<div class="card mb-4">

    <div class="card-body">

        <form method="GET">

            <div class="row align-items-end">

                <div class="col-lg-9 mb-3 mb-lg-0">

                    <label
                        for="id_carrera"
                        class="form-label">

                        Filtrar por carrera

                    </label>

                    <select
                        name="id_carrera"
                        id="id_carrera"
                        class="form-select">

                        <option value="0">
                            Todas las carreras
                        </option>

                        <?php foreach ($carreras as $carrera) { ?>

                            <option
                                value="<?= (int) $carrera["id_carrera"] ?>"
                                <?= $idCarrera === (int) $carrera["id_carrera"]
                                    ? "selected"
                                    : "" ?>>

                                <?= htmlspecialchars(
                                    $carrera["codigo"] .
                                    " - " .
                                    $carrera["nombre"]
                                ) ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

                <div class="col-lg-3 d-grid">

                    <button
                        type="submit"
                        class="btn btn-primary">

                        <i class="fa-solid fa-filter"></i>

                        Aplicar filtro

                    </button>

                </div>

            </div>

        </form>

    </div>

</div>

<?php if (!$rankingPorCarrera) { ?>

    <div class="alert alert-info">

        <i class="fa-solid fa-circle-info"></i>

        No existen resultados para mostrar en el ranking.

    </div>

<?php } ?>

<?php foreach ($rankingPorCarrera as $grupo) { ?>

    <?php

    $vacantes = (int) $grupo["vacantes"];

    $totalEvaluados = count($grupo["postulantes"]);

    $totalAdmitidosCalculados = 0;

    foreach ($grupo["postulantes"] as $indice => $persona) {

        $puesto = $indice + 1;

        $puntaje = (float) $persona["puntaje"];

        if (
            $puntaje >= $puntajeMinimo &&
            $puesto <= $vacantes
        ) {
            $totalAdmitidosCalculados++;
        }
    }

    $vacantesLibres = max(
        0,
        $vacantes - $totalAdmitidosCalculados
    );

    ?>

    <div class="card mb-4">

        <div class="card-header bg-primary text-white">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                <div>

                    <h4 class="mb-1">

                        <?= htmlspecialchars($grupo["codigo"]) ?>

                        -

                        <?= htmlspecialchars($grupo["nombre"]) ?>

                    </h4>

                    <small>
                        Ranking ordenado de mayor a menor puntaje
                    </small>

                </div>

                <div class="d-flex gap-2 flex-wrap">

                    <span class="badge bg-light text-dark fs-6">

                        Vacantes:
                        <?= $vacantes ?>

                    </span>

                    <span class="badge bg-success fs-6">

                        Admitidos calculados:
                        <?= $totalAdmitidosCalculados ?>

                    </span>

                    <span class="badge bg-warning text-dark fs-6">

                        Libres:
                        <?= $vacantesLibres ?>

                    </span>

                    <span class="badge bg-info text-dark fs-6">

                        Evaluados:
                        <?= $totalEvaluados ?>

                    </span>

                </div>

            </div>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-dark">

                        <tr>

                            <th class="text-center">
                                Puesto
                            </th>

                            <th>
                                Código
                            </th>

                            <th>
                                DNI
                            </th>

                            <th>
                                Postulante
                            </th>

                            <th class="text-center">
                                Puntaje
                            </th>

                            <th class="text-center">
                                Resultado
                            </th>

                            <th class="text-center">
                                Situación calculada
                            </th>

                            <th class="text-center">
                                Estado guardado
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($grupo["postulantes"] as $indice => $persona) { ?>

                        <?php

                        $puesto = $indice + 1;

                        $puntaje = (float) $persona["puntaje"];

                        $cumplePuntaje =
                            $puntaje >= $puntajeMinimo;

                        $obtieneVacante =
                            $cumplePuntaje &&
                            $puesto <= $vacantes;

                        if ($obtieneVacante) {

                            $situacionCalculada = "ADMITIDO";
                            $claseSituacion = "bg-success";

                        } elseif (!$cumplePuntaje) {

                            $situacionCalculada =
                                "NO ADMITIDO - PUNTAJE";

                            $claseSituacion = "bg-danger";

                        } else {

                            $situacionCalculada =
                                "NO ADMITIDO - SIN VACANTE";

                            $claseSituacion =
                                "bg-warning text-dark";
                        }

                        $nombreCompleto = trim(
                            $persona["apellido_paterno"] . " " .
                            $persona["apellido_materno"] . ", " .
                            $persona["nombres"]
                        );

                        ?>

                        <tr class="<?= $puesto <= 3 ? "table-warning" : "" ?>">

                            <td class="text-center">

                                <?php if ($puesto === 1) { ?>

                                    <i class="fa-solid fa-medal text-warning"></i>

                                <?php } elseif ($puesto === 2) { ?>

                                    <i class="fa-solid fa-medal text-secondary"></i>

                                <?php } elseif ($puesto === 3) { ?>

                                    <i class="fa-solid fa-award text-danger"></i>

                                <?php } ?>

                                <strong>
                                    <?= $puesto ?>
                                </strong>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $persona["codigo_postulante"]
                                ) ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $persona["dni"]
                                ) ?>

                            </td>

                            <td>

                                <?= htmlspecialchars($nombreCompleto) ?>

                            </td>

                            <td class="text-center">

                                <strong class="fs-5">

                                    <?= number_format(
                                        $puntaje,
                                        2
                                    ) ?>

                                </strong>

                            </td>

                            <td class="text-center">

                                <?php if ($persona["resultado"] === "APROBADO") { ?>

                                    <span class="badge bg-success">
                                        APROBADO
                                    </span>

                                <?php } elseif ($persona["resultado"] === "DESAPROBADO") { ?>

                                    <span class="badge bg-danger">
                                        DESAPROBADO
                                    </span>

                                <?php } else { ?>

                                    <span class="badge bg-secondary">
                                        PENDIENTE
                                    </span>

                                <?php } ?>

                            </td>

                            <td class="text-center">

                                <span class="badge <?= $claseSituacion ?>">

                                    <?= htmlspecialchars(
                                        $situacionCalculada
                                    ) ?>

                                </span>

                            </td>

                            <td class="text-center">

                                <?php if ($persona["estado_postulacion"] === "ADMITIDO") { ?>

                                    <span class="badge bg-success">
                                        ADMITIDO
                                    </span>

                                <?php } elseif ($persona["estado_postulacion"] === "NO ADMITIDO") { ?>

                                    <span class="badge bg-danger">
                                        NO ADMITIDO
                                    </span>

                                <?php } elseif ($persona["estado_postulacion"] === "EVALUADO") { ?>

                                    <span class="badge bg-info text-dark">
                                        EVALUADO
                                    </span>

                                <?php } else { ?>

                                    <span class="badge bg-secondary">
                                        REGISTRADO
                                    </span>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

<?php } ?>

<script>

const formularioAsignar =
    document.getElementById("formAsignarVacantes");

if (formularioAsignar) {

    formularioAsignar.addEventListener(
        "submit",
        function (evento) {

            evento.preventDefault();

            Swal.fire({
                title: "¿Asignar las vacantes?",
                text:
                    "El sistema actualizará los estados de todos " +
                    "los postulantes según su puntaje y las vacantes.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Sí, asignar",
                cancelButtonText: "Cancelar",
                confirmButtonColor: "#198754"
            }).then(function (resultado) {

                if (resultado.isConfirmed) {
                    formularioAsignar.submit();
                }

            });

        }
    );
}

</script>

<?php include __DIR__ . "/../includes/footer.php"; ?>