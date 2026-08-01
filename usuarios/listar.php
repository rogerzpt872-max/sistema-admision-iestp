<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: usuarios/listar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/conexion.php";

/*
|--------------------------------------------------------------------------
| Acceso exclusivo del administrador
|--------------------------------------------------------------------------
*/

soloAdministrador();

$pdo = Conexion::obtener();

/*
|--------------------------------------------------------------------------
| Obtener usuarios
|--------------------------------------------------------------------------
*/

try {

    $sql = "SELECT
                u.id_usuario,
                u.nombre_completo,
                u.usuario,
                u.correo,
                u.estado,
                u.ultimo_acceso,
                r.id_rol,
                r.nombre AS rol
            FROM usuarios u
            INNER JOIN roles r
                ON r.id_rol = u.id_rol
            ORDER BY
                u.nombre_completo ASC,
                u.usuario ASC";

    $stmt = $pdo->query($sql);

    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al listar usuarios: "
        .
        $error->getMessage()
    );

    $usuarios = [];

    $_SESSION["error"] =
        "No se pudo cargar la lista de usuarios.";

}


$totalUsuarios = count($usuarios);
$totalActivos = 0;
$totalInactivos = 0;
$totalesPorRol = [];
$totalAdministradoresActivos = 0;

foreach ($usuarios as $filaUsuario) {

    $rolResumen = trim(
        (string) ($filaUsuario["rol"] ?? "Sin rol")
    );

    if ($rolResumen === "") {
        $rolResumen = "Sin rol";
    }

    $totalesPorRol[$rolResumen] =
        ($totalesPorRol[$rolResumen] ?? 0) + 1;

    $activoResumen =
        (int) ($filaUsuario["estado"] ?? 0) === 1;

    if ($activoResumen) {
        $totalActivos++;
    } else {
        $totalInactivos++;
    }

    if (
        $activoResumen
        && $rolResumen === "Administrador"
    ) {
        $totalAdministradoresActivos++;
    }
}

ksort(
    $totalesPorRol,
    SORT_NATURAL | SORT_FLAG_CASE
);

$tituloPagina = "Administración de Usuarios";

require __DIR__ . "/../includes/header.php";

?>


<div class="row g-3 mb-4">

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 border-0">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Total usuarios</small>
                    <h3 class="mb-0"><?= $totalUsuarios ?></h3>
                </div>
                <i class="fa-solid fa-users fs-2 text-primary" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 border-0">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Activos</small>
                    <h3 class="mb-0 text-success"><?= $totalActivos ?></h3>
                </div>
                <i class="fa-solid fa-user-check fs-2 text-success" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 border-0">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Inactivos</small>
                    <h3 class="mb-0 text-secondary"><?= $totalInactivos ?></h3>
                </div>
                <i class="fa-solid fa-user-slash fs-2 text-secondary" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 border-0">
            <div class="card-body">
                <small class="text-muted d-block mb-2">Distribución por roles</small>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($totalesPorRol as $nombreRol => $cantidadRol): ?>
                        <span class="badge text-bg-light border">
                            <?= htmlspecialchars($nombreRol, ENT_QUOTES, "UTF-8") ?>:
                            <?= (int) $cantidadRol ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">

            <div class="col-md-5">
                <label for="filtroRol" class="form-label">
                    Filtrar por rol
                </label>
                <select id="filtroRol" class="form-select">
                    <option value="">Todos los roles</option>
                    <?php foreach (array_keys($totalesPorRol) as $nombreRol): ?>
                        <option value="<?= htmlspecialchars($nombreRol, ENT_QUOTES, "UTF-8") ?>">
                            <?= htmlspecialchars($nombreRol, ENT_QUOTES, "UTF-8") ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="filtroEstado" class="form-label">
                    Filtrar por estado
                </label>
                <select id="filtroEstado" class="form-select">
                    <option value="">Todos los estados</option>
                    <option value="Activo">Activo</option>
                    <option value="Inactivo">Inactivo</option>
                </select>
            </div>

            <div class="col-md-3">
                <button
                    type="button"
                    id="limpiarFiltrosUsuarios"
                    class="btn btn-outline-secondary w-100"
                >
                    <i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i>
                    Limpiar filtros
                </button>
            </div>

        </div>
    </div>
</div>

<div class="card shadow">

    <div
        class="card-header bg-dark text-white
               d-flex flex-wrap justify-content-between
               align-items-center gap-2"
    >

        <div>

            <h3 class="mb-1">

                <i class="fa-solid fa-users-gear"></i>

                Administración de Usuarios

            </h3>

            <small>

                Total registrados:
                <?= $totalUsuarios ?>

            </small>

        </div>

        <a
            class="btn btn-success"
            href="<?= URL_BASE ?>usuarios/registrar.php"
        >

            <i class="fa-solid fa-user-plus"></i>

            Nuevo usuario

        </a>

    </div>

    <div class="card-body">

        <?php if (empty($usuarios)): ?>

            <div class="alert alert-info">

                <i class="fa-solid fa-circle-info"></i>

                No existen usuarios registrados.

            </div>

        <?php endif; ?>

        <?php if (!empty($usuarios)): ?>

        <div class="table-responsive">

            <table
                id="tablaUsuarios"
                class="table table-bordered table-hover
                       table-striped align-middle w-100"
            >

                <thead class="table-dark">

                    <tr>

                        <th>#</th>

                        <th>Nombre completo</th>

                        <th>Usuario</th>

                        <th>Correo</th>

                        <th>Rol</th>

                        <th>Estado</th>

                        <th>Último acceso</th>

                        <th style="min-width: 310px;">

                            Acciones

                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach (
                        $usuarios as $indice => $usuario
                    ): ?>

                        <?php

                        $idUsuario =
                            (int) $usuario["id_usuario"];

                        $esUsuarioActual =
                            $idUsuario
                            ===
                            (int) (
                                $_SESSION["id_usuario"]
                                ?? 0
                            );

                        $estaActivo =
                            (int) $usuario["estado"] === 1;

                        $esUltimoAdministradorActivo =
                            $estaActivo
                            && trim((string) $usuario["rol"]) === "Administrador"
                            && $totalAdministradoresActivos <= 1;

                        $rolUsuario = trim(
                            (string) $usuario["rol"]
                        );

                        $clasesRol = [
                            "Administrador" => "bg-danger",
                            "Secretaría" => "bg-info text-dark",
                            "Caja" => "bg-success",
                            "Docente" => "bg-warning text-dark",
                            "Docente de Admisión" => "bg-primary",
                            "Director" => "bg-dark",
                            "Consulta" => "bg-secondary",
                            "Usuario" => "bg-primary"
                        ];

                        $claseRol =
                            $clasesRol[$rolUsuario]
                            ?? "bg-secondary";

                        $correo = trim(
                            (string) (
                                $usuario["correo"]
                                ?? ""
                            )
                        );

                        $ultimoAcceso = !empty(
                            $usuario["ultimo_acceso"]
                        )
                            ? date(
                                "d/m/Y H:i",
                                strtotime(
                                    $usuario["ultimo_acceso"]
                                )
                            )
                            : "Nunca";

                        ?>

                        <tr>

                            <td>

                                <?= $indice + 1 ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    (string) $usuario["nombre_completo"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                                <?php if ($esUsuarioActual): ?>

                                    <span
                                        class="badge bg-info text-dark ms-1"
                                    >

                                        <i class="fa-solid fa-user-check"></i>

                                        Sesión actual

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <code>

                                    <?= htmlspecialchars(
                                        (string) $usuario["usuario"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </code>

                            </td>

                            <td>

                                <?php if ($correo !== ""): ?>

                                    <a
                                        href="mailto:<?= htmlspecialchars(
                                            $correo
                                        ) ?>"
                                    >

                                        <?= htmlspecialchars($correo) ?>

                                    </a>

                                <?php else: ?>

                                    <span class="text-muted">

                                        Sin correo

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td class="text-center">

                                <span
                                    class="badge <?= $claseRol ?>"
                                >

                                    <?= htmlspecialchars(
                                        $rolUsuario
                                    ) ?>

                                </span>

                            </td>

                            <td class="text-center">

                                <?php if ($estaActivo): ?>

                                    <span class="badge bg-success">

                                        <i class="fa-solid fa-circle-check"></i>

                                        Activo

                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">

                                        <i class="fa-solid fa-circle-xmark"></i>

                                        Inactivo

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $ultimoAcceso
                                ) ?>

                            </td>

                            <td>

                                <div
                                    class="d-flex flex-wrap gap-1"
                                >

                                    <a
                                        class="btn btn-warning btn-sm"
                                        href="<?= URL_BASE ?>usuarios/editar.php?id=<?= $idUsuario ?>"
                                        title="Editar usuario"
                                        aria-label="Editar usuario <?= htmlspecialchars((string) $usuario["usuario"], ENT_QUOTES, "UTF-8") ?>"
                                    >

                                        <i class="fa-solid fa-pen-to-square"></i>

                                        Editar

                                    </a>

                                    <a
                                        class="btn btn-info btn-sm"
                                        href="<?= URL_BASE ?>usuarios/cambiar_password.php?id=<?= $idUsuario ?>"
                                        title="Cambiar contraseña"
                                        aria-label="Cambiar contraseña de <?= htmlspecialchars((string) $usuario["usuario"], ENT_QUOTES, "UTF-8") ?>"
                                    >

                                        <i class="fa-solid fa-key"></i>

                                        Contraseña

                                    </a>

                                    <?php if (!$esUsuarioActual && !$esUltimoAdministradorActivo): ?>

                                        <a
                                            class="btn <?= $estaActivo
                                                ? "btn-secondary"
                                                : "btn-success" ?> btn-sm"
                                            href="<?= URL_BASE ?>usuarios/cambiar_estado.php?id=<?= $idUsuario ?>&estado=<?= $estaActivo ? 0 : 1 ?>"
                                            title="<?= $estaActivo
                                                ? "Desactivar usuario"
                                                : "Activar usuario" ?>"
                                            onclick="return confirm(
                                                '¿Está seguro de <?= $estaActivo
                                                    ? "desactivar"
                                                    : "activar" ?> este usuario?'
                                            );"
                                        >

                                            <i
                                                class="fa-solid <?= $estaActivo
                                                    ? "fa-user-slash"
                                                    : "fa-user-check" ?>"
                                            ></i>

                                            <?= $estaActivo
                                                ? "Desactivar"
                                                : "Activar" ?>

                                        </a>

                                        <a
                                            class="btn btn-danger btn-sm"
                                            href="<?= URL_BASE ?>usuarios/eliminar.php?id=<?= $idUsuario ?>"
                                            title="Eliminar usuario"
                                            onclick="return confirm(
                                                '¿Está seguro de eliminar este usuario? Esta acción no se puede deshacer.'
                                            );"
                                        >

                                            <i class="fa-solid fa-trash"></i>

                                            Eliminar

                                        </a>

                                    <?php else: ?>

                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary btn-sm"
                                            disabled
                                            title="<?= $esUsuarioActual
                                                ? "No puede desactivar ni eliminar su propia cuenta"
                                                : "No puede desactivar ni eliminar al último administrador activo" ?>"
                                        >

                                            <i class="fa-solid fa-lock" aria-hidden="true"></i>

                                            <?= $esUsuarioActual
                                                ? "Cuenta actual"
                                                : "Último administrador" ?>

                                        </button>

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

document.addEventListener(
    "DOMContentLoaded",
    function () {

        if (
            typeof jQuery === "undefined"
            ||
            typeof jQuery.fn.DataTable === "undefined"
        ) {

            console.error(
                "DataTables o jQuery no están disponibles."
            );

            return;

        }

        const tablaElemento =
            document.getElementById("tablaUsuarios");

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
                autoWidth: false,
                pageLength: 10,

                lengthMenu: [
                    5,
                    10,
                    25,
                    50,
                    100
                ],

                order: [
                    [1, "asc"]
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

        const filtroRol =
            document.getElementById("filtroRol");

        const filtroEstado =
            document.getElementById("filtroEstado");

        const limpiarFiltros =
            document.getElementById(
                "limpiarFiltrosUsuarios"
            );

        if (filtroRol) {
            filtroRol.addEventListener(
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
                        .column(5)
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

                    if (filtroRol) {
                        filtroRol.value = "";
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

    }
);

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>