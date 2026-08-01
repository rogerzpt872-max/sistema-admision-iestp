<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/listar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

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

if (empty($_SESSION["csrf_eliminar_postulante"])) {
    $_SESSION["csrf_eliminar_postulante"] = bin2hex(random_bytes(32));
}

$csrfEliminar = $_SESSION["csrf_eliminar_postulante"];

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
                p.celular,
                p.foto,
                p.estado_postulacion,
                c.codigo AS codigo_carrera,
                c.nombre AS carrera
            FROM postulantes p
            INNER JOIN carreras c
                ON p.id_carrera = c.id_carrera
            ORDER BY p.id_postulante DESC";

    $stmt = $pdo->query($sql);

    $postulantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al listar postulantes: "
        .
        $error->getMessage()
    );

    $postulantes = [];

    $_SESSION["error"] =
        "No se pudo cargar la lista de postulantes.";
}

/*
|--------------------------------------------------------------------------
| Resumen por estados
|--------------------------------------------------------------------------
*/

$totalPostulantes = count($postulantes);
$totalRegistrados = 0;
$totalEvaluados = 0;
$totalAdmitidos = 0;
$totalNoAdmitidos = 0;

foreach ($postulantes as $postulante) {

    $estadoResumen = strtoupper(
        trim(
            (string) (
                $postulante["estado_postulacion"]
                ?? "REGISTRADO"
            )
        )
    );

    if ($estadoResumen === "ADMITIDO") {

        $totalAdmitidos++;

    } elseif ($estadoResumen === "NO ADMITIDO") {

        $totalNoAdmitidos++;

    } elseif ($estadoResumen === "EVALUADO") {

        $totalEvaluados++;

    } else {

        $totalRegistrados++;
    }
}

require __DIR__ . "/../includes/header.php";

?>

<div
    class="d-flex justify-content-between align-items-center
           flex-wrap gap-2 mb-4"
>

    <div>

        <h2 class="mb-1">

            <i class="fa-solid fa-user-graduate"></i>

            Gestión de Postulantes

        </h2>

        <p class="text-muted mb-0">

            Consulta y administra los postulantes registrados.

        </p>

    </div>

    <div class="d-flex gap-2 flex-wrap">

        <a
            href="<?= URL_BASE ?>postulantes/buscar.php"
            class="btn btn-primary"
        >

            <i class="fa-solid fa-magnifying-glass"></i>

            Buscar

        </a>

        <a
            href="<?= URL_BASE ?>postulantes/registrar.php"
            class="btn btn-success"
        >

            <i class="fa-solid fa-user-plus"></i>

            Nuevo postulante

        </a>

    </div>

</div>

<div class="row g-3 mb-4">

    <div class="col-sm-6 col-xl">

        <div class="card shadow-sm h-100">

            <div class="card-body">

                <div class="d-flex justify-content-between">

                    <div>

                        <small class="text-muted">
                            Total
                        </small>

                        <h3 class="mb-0">
                            <?= $totalPostulantes ?>
                        </h3>

                    </div>

                    <i class="fa-solid fa-users fs-2 text-primary"></i>

                </div>

            </div>

        </div>

    </div>

    <div class="col-sm-6 col-xl">

        <div class="card shadow-sm h-100">

            <div class="card-body">

                <div class="d-flex justify-content-between">

                    <div>

                        <small class="text-muted">
                            Registrados
                        </small>

                        <h3 class="mb-0">
                            <?= $totalRegistrados ?>
                        </h3>

                    </div>

                    <i class="fa-solid fa-user-clock fs-2 text-primary"></i>

                </div>

            </div>

        </div>

    </div>

    <div class="col-sm-6 col-xl">

        <div class="card shadow-sm h-100">

            <div class="card-body">

                <div class="d-flex justify-content-between">

                    <div>

                        <small class="text-muted">
                            Evaluados
                        </small>

                        <h3 class="mb-0">
                            <?= $totalEvaluados ?>
                        </h3>

                    </div>

                    <i class="fa-solid fa-file-circle-check fs-2 text-warning"></i>

                </div>

            </div>

        </div>

    </div>

    <div class="col-sm-6 col-xl">

        <div class="card shadow-sm h-100">

            <div class="card-body">

                <div class="d-flex justify-content-between">

                    <div>

                        <small class="text-muted">
                            Admitidos
                        </small>

                        <h3 class="mb-0">
                            <?= $totalAdmitidos ?>
                        </h3>

                    </div>

                    <i class="fa-solid fa-circle-check fs-2 text-success"></i>

                </div>

            </div>

        </div>

    </div>

    <div class="col-sm-6 col-xl">

        <div class="card shadow-sm h-100">

            <div class="card-body">

                <div class="d-flex justify-content-between">

                    <div>

                        <small class="text-muted">
                            No admitidos
                        </small>

                        <h3 class="mb-0">
                            <?= $totalNoAdmitidos ?>
                        </h3>

                    </div>

                    <i class="fa-solid fa-circle-xmark fs-2 text-danger"></i>

                </div>

            </div>

        </div>

    </div>

</div>

<div class="card shadow">

    <div class="card-header bg-light">

        <div class="row g-2 align-items-end">

            <div class="col-md-4">

                <label
                    for="filtroCarrera"
                    class="form-label"
                >

                    Filtrar por carrera

                </label>

                <select
                    id="filtroCarrera"
                    class="form-select"
                >

                    <option value="">
                        Todas las carreras
                    </option>

                </select>

            </div>

            <div class="col-md-4">

                <label
                    for="filtroEstado"
                    class="form-label"
                >

                    Filtrar por estado

                </label>

                <select
                    id="filtroEstado"
                    class="form-select"
                >

                    <option value="">
                        Todos los estados
                    </option>

                    <option value="REGISTRADO">
                        REGISTRADO
                    </option>

                    <option value="EVALUADO">
                        EVALUADO
                    </option>

                    <option value="ADMITIDO">
                        ADMITIDO
                    </option>

                    <option value="NO ADMITIDO">
                        NO ADMITIDO
                    </option>

                </select>

            </div>

            <div class="col-md-4">

                <button
                    type="button"
                    id="limpiarFiltros"
                    class="btn btn-outline-secondary w-100"
                >

                    <i class="fa-solid fa-filter-circle-xmark"></i>

                    Limpiar filtros

                </button>

            </div>

        </div>

    </div>

    <div class="card-body">

        <?php if (empty($postulantes)): ?>

            <div class="alert alert-info mb-0">

                <i class="fa-solid fa-circle-info"></i>

                No existen postulantes registrados.

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table
                    id="tablaPostulantes"
                    class="table table-bordered table-hover
                           table-striped align-middle w-100"
                >

                    <thead class="table-primary">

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
                                style="min-width: 230px;"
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

                                $claseEstado = "bg-success";

                            } elseif ($estado === "NO ADMITIDO") {

                                $claseEstado = "bg-danger";

                            } elseif ($estado === "EVALUADO") {

                                $claseEstado =
                                    "bg-warning text-dark";

                            } else {

                                $estado = "REGISTRADO";
                                $claseEstado = "bg-primary";
                            }

                            ?>

                            <tr>

                                <td class="text-center">

                                    <img
                                        src="<?= htmlspecialchars(
                                            $rutaFoto,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                        alt="Fotografía"
                                        loading="lazy"
                                        decoding="async"
                                        class="img-thumbnail"
                                        style="
                                            width: 65px;
                                            height: 75px;
                                            object-fit: cover;
                                            border-radius: 6px;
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
                                               gap-1 flex-wrap"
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

                                        <a
                                            href="<?= URL_BASE ?>postulantes/constancia.php?id=<?= (int) $fila["id_postulante"] ?>"
                                            class="btn btn-secondary btn-sm"
                                            title="Ver constancia"
                                            target="_blank"
                                        >

                                            <i class="fa-solid fa-file-lines"></i>

                                        </a>

                                        <?php if (esAdministrador()): ?>

                                            <form
                                                action="<?= URL_BASE ?>postulantes/eliminar.php"
                                                method="POST"
                                                class="d-inline form-eliminar" novalidate
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id_postulante"
                                                    value="<?= (int) $fila["id_postulante"] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars(
                                                        $csrfEliminar,
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger btn-sm"
                                                    title="Eliminar postulante"
                                                >

                                                    <i class="fa-solid fa-trash"></i>

                                                </button>

                                            </form>

                                        <?php endif; ?>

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

document.addEventListener("DOMContentLoaded", function () {

    if (
        typeof jQuery === "undefined"
        || typeof jQuery.fn.DataTable === "undefined"
    ) {
        return;
    }

    const tablaElemento =
        document.getElementById("tablaPostulantes");

    if (!tablaElemento) {
        return;
    }

    const tabla =
        jQuery(tablaElemento).DataTable({

            language: {
                url:
                    "https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json"
            },

            stateSave: true,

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

    const filtroCarrera =
        document.getElementById("filtroCarrera");

    const filtroEstado =
        document.getElementById("filtroEstado");

    const limpiarFiltros =
        document.getElementById("limpiarFiltros");

    if (filtroCarrera) {

        const carreras = new Set();

        tabla
            .column(4)
            .data()
            .each(function (valor) {

                const temporal =
                    document.createElement("div");

                temporal.innerHTML = valor;

                const texto =
                    (temporal.textContent || "")
                        .trim()
                        .replace(/\s+/g, " ");

                if (texto !== "") {
                    carreras.add(texto);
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

        filtroCarrera.addEventListener(
            "change",
            function () {

                tabla
                    .column(4)
                    .search(
                        this.value,
                        false,
                        true
                    )
                    .draw();
            }
        );
    }

    if (filtroEstado) {

        filtroEstado.addEventListener(
            "change",
            function () {

                tabla
                    .column(6)
                    .search(
                        this.value,
                        false,
                        true
                    )
                    .draw();
            }
        );
    }

    if (limpiarFiltros) {

        limpiarFiltros.addEventListener(
            "click",
            function () {

                if (filtroCarrera) {
                    filtroCarrera.value = "";
                }

                if (filtroEstado) {
                    filtroEstado.value = "";
                }

                tabla
                    .search("")
                    .columns()
                    .search("")
                    .draw();
            }
        );
    }

    document
        .querySelectorAll(".form-eliminar")
        .forEach(function (formulario) {

            formulario.addEventListener(
                "submit",
                function (evento) {

                    const confirmado =
                        window.confirm(
                            "¿Está seguro de eliminar este postulante? Esta acción no se puede deshacer."
                        );

                    if (!confirmado) {
                        evento.preventDefault();
                        return;
                    }

                    const boton =
                        formulario.querySelector(
                            'button[type="submit"]'
                        );

                    if (boton) {
                        if (boton.disabled) {
                            evento.preventDefault();
                            return;
                        }
                        boton.disabled = true;
                        boton.setAttribute("aria-busy","true");
                        boton.innerHTML =
                            '<i class="fa-solid fa-spinner fa-spin"></i>';
                    }
                }
            );
        });
});

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>