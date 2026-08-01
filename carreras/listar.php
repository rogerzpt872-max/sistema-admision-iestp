<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carreras/listar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();

if (!(esAdministrador() || esUsuario())) {
    header("Location: " . URL_BASE . "acceso_denegado.php");
    exit();
}

$pdo = Conexion::obtener();

if (empty($_SESSION["csrf_eliminar_carrera"])) {
    $_SESSION["csrf_eliminar_carrera"] = bin2hex(random_bytes(32));
}

$csrfEliminar = $_SESSION["csrf_eliminar_carrera"];

$sql = "
    SELECT
        id_carrera,
        codigo,
        nombre,
        descripcion,
        color_carnet,
        vacantes,
        estado,
        fecha_registro
    FROM carreras
    ORDER BY nombre ASC
";

try {

    $carreras = $pdo
        ->query($sql)
        ->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al listar carreras: "
        . $error->getMessage()
    );

    $carreras = [];

    $_SESSION["error"] =
        "No se pudo cargar la lista de carreras.";
}

$totalCarreras = count($carreras);
$totalActivas = 0;
$totalInactivas = 0;

foreach ($carreras as $carreraResumen) {

    if ((int) $carreraResumen["estado"] === 1) {
        $totalActivas++;
    } else {
        $totalInactivas++;
    }
}

include __DIR__ . "/../includes/header.php";

?>

<div class="d-flex justify-content-between align-items-center mb-4">

    <div>

        <h2 class="titulo-modulo mb-1">
            <i class="fa-solid fa-building-columns"></i>
            Gestión de Carreras
        </h2>

        <p class="text-muted mb-0">
            Administre los programas de estudio y sus vacantes.
        </p>

    </div>

    <?php if (esAdministrador()) { ?>

        <a
            href="<?= URL_BASE ?>carreras/registrar.php"
            class="btn btn-success">

            <i class="fa-solid fa-plus"></i>
            Nueva Carrera

        </a>

    <?php } ?>

</div>

<div class="row g-3 mb-4">

    <div class="col-md-4">

        <div class="card shadow-sm h-100">

            <div class="card-body">

                <small class="text-muted">
                    Total de carreras
                </small>

                <h3 class="mb-0">
                    <?= $totalCarreras ?>
                </h3>

            </div>

        </div>

    </div>

    <div class="col-md-4">

        <div class="card shadow-sm h-100">

            <div class="card-body">

                <small class="text-muted">
                    Activas
                </small>

                <h3 class="mb-0 text-success">
                    <?= $totalActivas ?>
                </h3>

            </div>

        </div>

    </div>

    <div class="col-md-4">

        <div class="card shadow-sm h-100">

            <div class="card-body">

                <small class="text-muted">
                    Inactivas
                </small>

                <h3 class="mb-0 text-secondary">
                    <?= $totalInactivas ?>
                </h3>

            </div>

        </div>

    </div>

</div>

<div class="card">

    <div class="card-body">

        <div class="row g-2 mb-3">

            <div class="col-md-6">

                <label
                    for="buscarCarrera"
                    class="form-label"
                >
                    Buscar
                </label>

                <input
                    type="search"
                    id="buscarCarrera"
                    class="form-control"
                    placeholder="Código, nombre o descripción..."
                    autocomplete="off"
                >

            </div>

            <div class="col-md-4">

                <label
                    for="filtroEstadoCarrera"
                    class="form-label"
                >
                    Estado
                </label>

                <select
                    id="filtroEstadoCarrera"
                    class="form-select"
                >

                    <option value="">
                        Todos
                    </option>

                    <option value="ACTIVO">
                        Activo
                    </option>

                    <option value="INACTIVO">
                        Inactivo
                    </option>

                </select>

            </div>

            <div class="col-md-2 d-flex align-items-end">

                <button
                    type="button"
                    id="limpiarFiltrosCarrera"
                    class="btn btn-outline-secondary w-100"
                >
                    Limpiar
                </button>

            </div>

        </div>

        <div class="table-responsive">

            <table id="tablaCarreras" class="table table-bordered table-hover align-middle datatable">

                <thead class="table-dark">

                    <tr>

                        <th>#</th>

                        <th>Código</th>

                        <th>Nombre</th>

                        <th>Descripción</th>

                        <th>Vacantes</th>

                        <th>Estado</th>

                        <th>Fecha</th>

                        <?php if (esAdministrador()) { ?>

                            <th width="190">
                                Acciones
                            </th>

                        <?php } ?>

                    </tr>

                </thead>

                <tbody>

                <?php if (!$carreras) { ?>

                    <tr>

                        <td
                            colspan="<?= esAdministrador() ? 8 : 7 ?>"
                            class="text-center text-muted">

                            No existen carreras registradas.

                        </td>

                    </tr>

                <?php } ?>

                <?php foreach ($carreras as $indice => $carrera) { ?>

                    <tr
                        data-search="<?= htmlspecialchars(
                            strtolower(
                                (string) $carrera["codigo"]
                                . " "
                                . (string) $carrera["nombre"]
                                . " "
                                . (string) ($carrera["descripcion"] ?? "")
                            ),
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        data-estado="<?= (int) $carrera["estado"] === 1
                            ? "ACTIVO"
                            : "INACTIVO" ?>"
                    >

                        <td>
                            <?= $indice + 1 ?>
                        </td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($carrera["codigo"]) ?>
                            </strong>
                        </td>

                        <td>
                            <span class="d-inline-block rounded-circle me-2 border" style="width:16px;height:16px;background:<?= htmlspecialchars($carrera["color_carnet"] ?? "#0D6EFD", ENT_QUOTES, "UTF-8") ?>"></span><?= htmlspecialchars($carrera["nombre"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $carrera["descripcion"] ?? ""
                            ) ?>
                        </td>

                        <td class="text-center">
                            <?= (int) $carrera["vacantes"] ?>
                        </td>

                        <td class="text-center">

                            <?php if ((int) $carrera["estado"] === 1) { ?>

                                <span class="badge bg-success">
                                    Activo
                                </span>

                            <?php } else { ?>

                                <span class="badge bg-secondary">
                                    Inactivo
                                </span>

                            <?php } ?>

                        </td>

                        <td>
                            <?= date(
                                "d/m/Y",
                                strtotime($carrera["fecha_registro"])
                            ) ?>
                        </td>

                        <?php if (esAdministrador()) { ?>

                            <td>

                                <div class="d-flex gap-1 flex-wrap">

                                    <a
                                        href="<?= URL_BASE ?>carreras/editar.php?id=<?= (int) $carrera["id_carrera"] ?>"
                                        class="btn btn-warning btn-sm">

                                        <i class="fa-solid fa-pen"></i>
                                        Editar

                                    </a>

                                    <form
                                        action="<?= URL_BASE ?>carreras/eliminar.php"
                                        method="POST"
                                        class="form-eliminar">

                                        <input
                                            type="hidden"
                                            name="id_carrera"
                                            value="<?= (int) $carrera["id_carrera"] ?>">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(
                                                $csrfEliminar,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>">

                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-sm">

                                            <i class="fa-solid fa-trash"></i>
                                            Eliminar

                                        </button>

                                    </form>

                                </div>

                            </td>

                        <?php } ?>

                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script>

document.addEventListener("DOMContentLoaded", function () {

    const tabla =
        document.getElementById("tablaCarreras");

    const buscador =
        document.getElementById("buscarCarrera");

    const filtroEstado =
        document.getElementById("filtroEstadoCarrera");

    const limpiar =
        document.getElementById("limpiarFiltrosCarrera");

    if (!tabla) {
        return;
    }

    const filas =
        Array.from(
            tabla.querySelectorAll(
                "tbody tr[data-search]"
            )
        );

    function aplicarFiltros() {

        const texto =
            buscador
                ? buscador.value
                    .trim()
                    .toLowerCase()
                : "";

        const estado =
            filtroEstado
                ? filtroEstado.value
                : "";

        filas.forEach(function (fila) {

            const coincideTexto =
                texto === ""
                || (
                    fila.dataset.search
                    || ""
                ).includes(texto);

            const coincideEstado =
                estado === ""
                || (
                    fila.dataset.estado
                    || ""
                ) === estado;

            fila.hidden =
                !(coincideTexto && coincideEstado);
        });
    }

    if (buscador) {
        buscador.addEventListener(
            "input",
            aplicarFiltros
        );
    }

    if (filtroEstado) {
        filtroEstado.addEventListener(
            "change",
            aplicarFiltros
        );
    }

    if (limpiar) {
        limpiar.addEventListener(
            "click",
            function () {

                if (buscador) {
                    buscador.value = "";
                }

                if (filtroEstado) {
                    filtroEstado.value = "";
                }

                aplicarFiltros();
            }
        );
    }

    document
        .querySelectorAll(".form-eliminar")
        .forEach(function (formulario) {

            formulario.addEventListener(
                "submit",
                function (evento) {

                    if (
                        !window.confirm(
                            "¿Está seguro de eliminar esta carrera? Esta acción puede fallar si tiene postulantes relacionados."
                        )
                    ) {
                        evento.preventDefault();
                        return;
                    }

                    const boton =
                        formulario.querySelector(
                            'button[type="submit"]'
                        );

                    if (boton) {
                        boton.disabled = true;
                        boton.innerHTML =
                            '<i class="fa-solid fa-spinner fa-spin"></i>';
                    }
                }
            );
        });
});

</script>

<?php include __DIR__ . "/../includes/footer.php"; ?>