<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/buscar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

/*
|--------------------------------------------------------------------------
| Permisos
|--------------------------------------------------------------------------
*/

administradorDocente();

$pdo = Conexion::obtener();

/*
|--------------------------------------------------------------------------
| Parámetros de búsqueda
|--------------------------------------------------------------------------
*/

$buscar = trim(
    $_GET["buscar"]
    ?? ""
);

$filtroEstado = strtoupper(
    trim(
        $_GET["estado"]
        ?? ""
    )
);

$filtroCarrera = filter_input(
    INPUT_GET,
    "id_carrera",
    FILTER_VALIDATE_INT
);

$estadosPermitidos = [
    "",
    "REGISTRADO",
    "EVALUADO",
    "ADMITIDO",
    "NO ADMITIDO"
];

if (
    !in_array(
        $filtroEstado,
        $estadosPermitidos,
        true
    )
) {
    $filtroEstado = "";
}

/*
|--------------------------------------------------------------------------
| Obtener carreras
|--------------------------------------------------------------------------
*/

try {

    $carreras = $pdo->query(
        "SELECT
            id_carrera,
            codigo,
            nombre
         FROM carreras
         WHERE estado = 1
         ORDER BY nombre ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al cargar carreras en búsqueda: "
        .
        $error->getMessage()
    );

    $carreras = [];
}

/*
|--------------------------------------------------------------------------
| Consultar postulantes
|--------------------------------------------------------------------------
*/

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
                p.celular,
                c.id_carrera,
                c.codigo AS codigo_carrera,
                c.nombre AS carrera
            FROM postulantes p
            INNER JOIN carreras c
                ON p.id_carrera = c.id_carrera
            WHERE p.estado = 1";

    $parametros = [];

    if ($buscar !== "") {

        $sql .= " AND (
                    p.codigo_postulante LIKE :buscar_codigo
                    OR p.dni LIKE :buscar_dni
                    OR p.apellido_paterno LIKE :buscar_paterno
                    OR p.apellido_materno LIKE :buscar_materno
                    OR p.nombres LIKE :buscar_nombres
                    OR c.codigo LIKE :buscar_codigo_carrera
                    OR c.nombre LIKE :buscar_carrera
                )";

        $textoBuscar = "%" . $buscar . "%";

        $parametros[":buscar_codigo"] = $textoBuscar;
        $parametros[":buscar_dni"] = $textoBuscar;
        $parametros[":buscar_paterno"] = $textoBuscar;
        $parametros[":buscar_materno"] = $textoBuscar;
        $parametros[":buscar_nombres"] = $textoBuscar;
        $parametros[":buscar_codigo_carrera"] = $textoBuscar;
        $parametros[":buscar_carrera"] = $textoBuscar;
    }

    if ($filtroEstado !== "") {

        $sql .= "
            AND p.estado_postulacion = :estado";

        $parametros[":estado"] =
            $filtroEstado;
    }

    if ($filtroCarrera) {

        $sql .= "
            AND p.id_carrera = :id_carrera";

        $parametros[":id_carrera"] =
            $filtroCarrera;
    }

    $sql .= "
        ORDER BY p.id_postulante DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($parametros);

    $postulantes = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $error) {

    error_log(
        "Error al buscar postulantes: "
        .
        $error->getMessage()
    );

    $postulantes = [];

    $_SESSION["error"] =
        "No fue posible realizar la búsqueda.";
}

require __DIR__ . "/../includes/header.php";

?>

<div
    class="d-flex justify-content-between
           align-items-center flex-wrap gap-2 mb-4"
>

    <div>

        <h2 class="mb-1">

            <i class="fa-solid fa-magnifying-glass"></i>

            Buscar Postulantes

        </h2>

        <p class="text-muted mb-0">

            Resultados encontrados:
            <strong><?= count($postulantes) ?></strong>

        </p>

    </div>

    <a
        href="<?= URL_BASE ?>postulantes/listar.php"
        class="btn btn-secondary"
    >

        <i class="fa-solid fa-arrow-left"></i>

        Volver

    </a>

</div>

<div class="card shadow mb-4">

    <div class="card-header bg-primary text-white">

        <h5 class="mb-0">

            <i class="fa-solid fa-filter"></i>

            Criterios de búsqueda

        </h5>

    </div>

    <div class="card-body">

        <form
            method="GET"
            action=""
        >

            <div class="row g-3">

                <div class="col-lg-5">

                    <label
                        for="buscar"
                        class="form-label"
                    >

                        Texto de búsqueda

                    </label>

                    <input
                        type="text"
                        name="buscar"
                        id="buscar"
                        class="form-control"
                        placeholder="DNI, código, nombres o carrera"
                        maxlength="150"
                        value="<?= htmlspecialchars($buscar) ?>"
                    >

                </div>

                <div class="col-lg-3">

                    <label
                        for="estado"
                        class="form-label"
                    >

                        Estado

                    </label>

                    <select
                        name="estado"
                        id="estado"
                        class="form-select"
                    >

                        <option value="">
                            Todos
                        </option>

                        <?php foreach (
                            [
                                "REGISTRADO",
                                "EVALUADO",
                                "ADMITIDO",
                                "NO ADMITIDO"
                            ] as $estado
                        ): ?>

                            <option
                                value="<?= $estado ?>"
                                <?= $filtroEstado === $estado
                                    ? "selected"
                                    : "" ?>
                            >

                                <?= $estado ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-lg-3">

                    <label
                        for="id_carrera"
                        class="form-label"
                    >

                        Carrera

                    </label>

                    <select
                        name="id_carrera"
                        id="id_carrera"
                        class="form-select"
                    >

                        <option value="">
                            Todas
                        </option>

                        <?php foreach ($carreras as $carrera): ?>

                            <option
                                value="<?= (int) $carrera["id_carrera"] ?>"
                                <?= (int) $filtroCarrera
                                    ===
                                    (int) $carrera["id_carrera"]
                                    ? "selected"
                                    : "" ?>
                            >

                                <?= htmlspecialchars(
                                    $carrera["codigo"]
                                    .
                                    " - "
                                    .
                                    $carrera["nombre"]
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-lg-1 d-grid">

                    <label class="form-label d-none d-lg-block">
                        &nbsp;
                    </label>

                    <button
                        type="submit"
                        class="btn btn-primary"
                        title="Buscar"
                    >

                        <i class="fa-solid fa-magnifying-glass"></i>

                    </button>

                </div>

            </div>

            <div class="mt-3">

                <a
                    href="<?= URL_BASE ?>postulantes/buscar.php"
                    class="btn btn-outline-secondary btn-sm"
                >

                    <i class="fa-solid fa-filter-circle-xmark"></i>

                    Limpiar filtros

                </a>

            </div>

        </form>

    </div>

</div>

<div class="card shadow">

    <div class="card-body">

        <?php if (empty($postulantes)): ?>

            <div class="alert alert-info mb-0">

                <i class="fa-solid fa-circle-info"></i>

                No se encontraron postulantes con los criterios indicados.

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table
                    id="tablaBusqueda"
                    class="table table-bordered table-hover
                           table-striped align-middle w-100"
                >

                    <thead class="table-dark">

                        <tr>

                            <th class="text-center">
                                Foto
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

                            <th>
                                Carrera
                            </th>

                            <th>
                                Celular
                            </th>

                            <th class="text-center">
                                Estado
                            </th>

                            <th
                                class="text-center"
                                style="min-width: 190px;"
                            >

                                Acciones

                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($postulantes as $fila): ?>

                            <?php

                            $rutaFoto =
                                URL_BASE
                                .
                                "assets/img/sin_foto.png";

                            if (!empty($fila["foto"])) {

                                $nombreFoto = basename(
                                    (string) $fila["foto"]
                                );

                                $fotoFisica =
                                    __DIR__
                                    .
                                    "/../fotos/"
                                    .
                                    $nombreFoto;

                                if (is_file($fotoFisica)) {

                                    $rutaFoto =
                                        URL_BASE
                                        .
                                        "fotos/"
                                        .
                                        rawurlencode($nombreFoto);
                                }
                            }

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

                            $estado = strtoupper(
                                trim(
                                    (string) (
                                        $fila["estado_postulacion"]
                                        ?? "REGISTRADO"
                                    )
                                )
                            );

                            if ($estado === "ADMITIDO") {

                                $claseEstado =
                                    "bg-success";

                            } elseif ($estado === "NO ADMITIDO") {

                                $claseEstado =
                                    "bg-danger";

                            } elseif ($estado === "EVALUADO") {

                                $claseEstado =
                                    "bg-warning text-dark";

                            } else {

                                $estado =
                                    "REGISTRADO";

                                $claseEstado =
                                    "bg-primary";
                            }

                            ?>

                            <tr>

                                <td class="text-center">

                                    <img
                                        src="<?= htmlspecialchars($rutaFoto) ?>"
                                        alt="Fotografía"
                                        class="img-thumbnail"
                                        style="
                                            width: 65px;
                                            height: 75px;
                                            object-fit: cover;
                                        "
                                        onerror="this.src='<?= URL_BASE ?>assets/img/sin_foto.png'"
                                    >

                                </td>

                                <td>

                                    <strong>

                                        <?= htmlspecialchars(
                                            $fila["codigo_postulante"]
                                            ?: "SIN CÓDIGO"
                                        ) ?>

                                    </strong>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $fila["dni"]
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $nombreCompleto
                                    ) ?>

                                </td>

                                <td>

                                    <small class="text-muted">

                                        <?= htmlspecialchars(
                                            $fila["codigo_carrera"]
                                        ) ?>

                                    </small>

                                    <br>

                                    <?= htmlspecialchars(
                                        $fila["carrera"]
                                    ) ?>

                                </td>

                                <td>

                                    <?= !empty($fila["celular"])
                                        ? htmlspecialchars(
                                            $fila["celular"]
                                        )
                                        : "Sin registrar" ?>

                                </td>

                                <td class="text-center">

                                    <span
                                        class="badge <?= $claseEstado ?>"
                                    >

                                        <?= htmlspecialchars($estado) ?>

                                    </span>

                                </td>

                                <td class="text-center">

                                    <div
                                        class="d-flex justify-content-center
                                               flex-wrap gap-1"
                                    >

                                        <a
                                            href="<?= URL_BASE ?>postulantes/detalle.php?id=<?= (int) $fila["id_postulante"] ?>"
                                            class="btn btn-info btn-sm"
                                            title="Ver detalle"
                                        >

                                            <i class="fa-solid fa-eye"></i>

                                        </a>

                                        <?php if (esUsuarioInterno()): ?>

                                            <a
                                                href="<?= URL_BASE ?>postulantes/editar.php?id=<?= (int) $fila["id_postulante"] ?>"
                                                class="btn btn-warning btn-sm"
                                                title="Editar postulante"
                                            >

                                                <i class="fa-solid fa-pen"></i>

                                            </a>

                                        <?php endif; ?>

                                        <a
                                            href="<?= URL_BASE ?>carnets/carnet.php?id=<?= (int) $fila["id_postulante"] ?>"
                                            class="btn btn-success btn-sm"
                                            title="Generar carnet"
                                            target="_blank"
                                        >

                                            <i class="fa-solid fa-id-card"></i>

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

<script>

document.addEventListener(
    "DOMContentLoaded",
    function () {

        if (
            typeof jQuery === "undefined"
            ||
            typeof jQuery.fn.DataTable === "undefined"
        ) {
            return;
        }

        jQuery("#tablaBusqueda").DataTable({

            language: {

                url:
                    "https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json"

            },

            pageLength: 10,

            lengthMenu: [
                5,
                10,
                25,
                50
            ],

            order: [
                [1, "desc"]
            ],

            columnDefs: [

                {
                    orderable: false,
                    searchable: false,
                    targets: [
                        0,
                        7
                    ]
                }

            ]

        });

    }
);

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>