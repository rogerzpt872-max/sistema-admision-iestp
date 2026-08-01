<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: auditoria/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/conexion.php";

exigirPermiso("auditoria.ver");

$pdo = Conexion::obtener();

$usuarioFiltro =
    trim(
        (string) (
            $_GET["usuario"]
            ?? ""
        )
    );

$moduloFiltro =
    trim(
        (string) (
            $_GET["modulo"]
            ?? ""
        )
    );

$accionFiltro =
    trim(
        (string) (
            $_GET["accion"]
            ?? ""
        )
    );

$fechaDesde =
    trim(
        (string) (
            $_GET["desde"]
            ?? ""
        )
    );

$fechaHasta =
    trim(
        (string) (
            $_GET["hasta"]
            ?? ""
        )
    );

$where = [];
$parametros = [];

if ($usuarioFiltro !== "") {

    $where[] =
        "a.usuario LIKE :usuario";

    $parametros[":usuario"] =
        "%" . $usuarioFiltro . "%";
}

if ($moduloFiltro !== "") {

    $where[] =
        "a.modulo = :modulo";

    $parametros[":modulo"] =
        $moduloFiltro;
}

if ($accionFiltro !== "") {

    $where[] =
        "a.accion = :accion";

    $parametros[":accion"] =
        $accionFiltro;
}

if (
    preg_match(
        '/^\d{4}-\d{2}-\d{2}$/',
        $fechaDesde
    )
) {

    $where[] =
        "a.fecha >= :desde";

    $parametros[":desde"] =
        $fechaDesde
        . " 00:00:00";
}

if (
    preg_match(
        '/^\d{4}-\d{2}-\d{2}$/',
        $fechaHasta
    )
) {

    $where[] =
        "a.fecha <= :hasta";

    $parametros[":hasta"] =
        $fechaHasta
        . " 23:59:59";
}

$sqlWhere =
    $where !== []
        ? " WHERE "
            . implode(
                " AND ",
                $where
            )
        : "";

try {

    $sql = "SELECT
                a.id_auditoria,
                a.id_usuario,
                a.usuario,
                a.modulo,
                a.accion,
                a.detalle,
                a.direccion_ip,
                a.navegador,
                a.fecha
            FROM auditoria a"
            . $sqlWhere
            . "
            ORDER BY
                a.id_auditoria DESC
            LIMIT 2000";

    $stmt = $pdo->prepare($sql);

    $stmt->execute(
        $parametros
    );

    $registros =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

    $modulos =
        $pdo->query(
            "SELECT DISTINCT modulo
             FROM auditoria
             WHERE modulo IS NOT NULL
               AND modulo <> ''
             ORDER BY modulo"
        )->fetchAll(
            PDO::FETCH_COLUMN
        );

    $acciones =
        $pdo->query(
            "SELECT DISTINCT accion
             FROM auditoria
             WHERE accion IS NOT NULL
               AND accion <> ''
             ORDER BY accion"
        )->fetchAll(
            PDO::FETCH_COLUMN
        );

} catch (PDOException $error) {

    error_log(
        "Error al consultar auditoría: "
        . $error->getMessage()
    );

    $registros = [];
    $modulos = [];
    $acciones = [];

    $_SESSION["error"] =
        "No fue posible cargar la auditoría.";
}

$totalRegistros =
    count($registros);

$tituloPagina =
    "Auditoría del Sistema";

require __DIR__
    . "/../includes/header.php";

?>

<div
    class="d-flex justify-content-between
           align-items-center flex-wrap
           gap-2 mb-4"
>

    <div>

        <h2 class="mb-1">

            <i
                class="fa-solid fa-clipboard-list"
                aria-hidden="true"
            ></i>

            Auditoría del Sistema

        </h2>

        <p class="text-muted mb-0">

            Historial de actividades realizadas
            dentro del sistema.

        </p>

    </div>

    <span class="badge bg-primary fs-6">

        <?= $totalRegistros ?>
        registro(s)

    </span>

</div>

<div class="card shadow-sm mb-4">

    <div class="card-body">

        <form
            method="GET"
            class="row g-3 align-items-end"
        >

            <div class="col-md-3">

                <label
                    for="usuario"
                    class="form-label"
                >
                    Usuario
                </label>

                <input
                    type="text"
                    name="usuario"
                    id="usuario"
                    class="form-control"
                    maxlength="50"
                    value="<?= htmlspecialchars(
                        $usuarioFiltro,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                >

            </div>

            <div class="col-md-2">

                <label
                    for="modulo"
                    class="form-label"
                >
                    Módulo
                </label>

                <select
                    name="modulo"
                    id="modulo"
                    class="form-select"
                >

                    <option value="">
                        Todos
                    </option>

                    <?php foreach (
                        $modulos as $modulo
                    ): ?>

                        <option
                            value="<?= htmlspecialchars(
                                (string) $modulo,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            <?= $moduloFiltro
                                === (string) $modulo
                                    ? "selected"
                                    : "" ?>
                        >

                            <?= htmlspecialchars(
                                (string) $modulo,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-2">

                <label
                    for="accion"
                    class="form-label"
                >
                    Acción
                </label>

                <select
                    name="accion"
                    id="accion"
                    class="form-select"
                >

                    <option value="">
                        Todas
                    </option>

                    <?php foreach (
                        $acciones as $accion
                    ): ?>

                        <option
                            value="<?= htmlspecialchars(
                                (string) $accion,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            <?= $accionFiltro
                                === (string) $accion
                                    ? "selected"
                                    : "" ?>
                        >

                            <?= htmlspecialchars(
                                (string) $accion,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-2">

                <label
                    for="desde"
                    class="form-label"
                >
                    Desde
                </label>

                <input
                    type="date"
                    name="desde"
                    id="desde"
                    class="form-control"
                    value="<?= htmlspecialchars(
                        $fechaDesde,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                >

            </div>

            <div class="col-md-2">

                <label
                    for="hasta"
                    class="form-label"
                >
                    Hasta
                </label>

                <input
                    type="date"
                    name="hasta"
                    id="hasta"
                    class="form-control"
                    value="<?= htmlspecialchars(
                        $fechaHasta,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                >

            </div>

            <div class="col-md-1 d-grid gap-2">

                <button
                    type="submit"
                    class="btn btn-primary"
                    title="Aplicar filtros"
                >
                    <i
                        class="fa-solid fa-filter"
                        aria-hidden="true"
                    ></i>
                </button>

                <a
                    href="<?= URL_BASE ?>auditoria/index.php"
                    class="btn btn-outline-secondary"
                    title="Limpiar filtros"
                >
                    <i
                        class="fa-solid fa-rotate-left"
                        aria-hidden="true"
                    ></i>
                </a>

            </div>

        </form>

    </div>

</div>

<div class="card shadow">

    <div class="card-body">

        <?php if (
            empty($registros)
        ): ?>

            <div class="alert alert-info mb-0">

                <i
                    class="fa-solid fa-circle-info"
                    aria-hidden="true"
                ></i>

                No existen registros de auditoría
                para los filtros seleccionados.

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table
                    id="tablaAuditoria"
                    class="table table-bordered
                           table-striped table-hover
                           align-middle w-100"
                >

                    <thead class="table-dark">

                        <tr>

                            <th>Fecha</th>
                            <th>Usuario</th>
                            <th>Módulo</th>
                            <th>Acción</th>
                            <th>Detalle</th>
                            <th>IP</th>
                            <th>Navegador</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach (
                        $registros as $registro
                    ): ?>

                        <tr>

                            <td>

                                <?= htmlspecialchars(
                                    date(
                                        "d/m/Y H:i:s",
                                        strtotime(
                                            (string) $registro["fecha"]
                                        )
                                    ),
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </td>

                            <td>

                                <strong>

                                    <?= htmlspecialchars(
                                        (string) (
                                            $registro["usuario"]
                                            ?? "SISTEMA"
                                        ),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </strong>

                            </td>

                            <td>

                                <span class="badge bg-secondary">

                                    <?= htmlspecialchars(
                                        (string) $registro["modulo"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </span>

                            </td>

                            <td>

                                <span class="badge bg-primary">

                                    <?= htmlspecialchars(
                                        (string) $registro["accion"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </span>

                            </td>

                            <td style="min-width:280px;">

                                <?= nl2br(
                                    htmlspecialchars(
                                        (string) (
                                            $registro["detalle"]
                                            ?? ""
                                        ),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    )
                                ) ?>

                            </td>

                            <td>

                                <code>

                                    <?= htmlspecialchars(
                                        (string) (
                                            $registro["direccion_ip"]
                                            ?? "—"
                                        ),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </code>

                            </td>

                            <td
                                style="max-width:260px;"
                                class="text-truncate"
                                title="<?= htmlspecialchars(
                                    (string) (
                                        $registro["navegador"]
                                        ?? ""
                                    ),
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>"
                            >

                                <?= htmlspecialchars(
                                    (string) (
                                        $registro["navegador"]
                                        ?? "—"
                                    ),
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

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
            || typeof jQuery.fn.DataTable
                === "undefined"
        ) {
            return;
        }

        const tabla =
            document.getElementById(
                "tablaAuditoria"
            );

        if (!tabla) {
            return;
        }

        jQuery(tabla).DataTable({

            stateSave: true,
            pageLength: 25,

            lengthMenu: [
                10,
                25,
                50,
                100
            ],

            order: [
                [0, "desc"]
            ],

            columnDefs: [
                {
                    orderable: false,
                    targets: [
                        4,
                        6
                    ]
                }
            ],

            language: {
                url:
                    "https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json"
            }
        });
    }
);

</script>

<?php
require __DIR__
    . "/../includes/footer.php";
?>