<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: pagos/estado.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();

$pdo = Conexion::obtener();

function ePago(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, "UTF-8");
}

$buscar = trim($_GET["buscar"] ?? "");
$estadoFiltro = strtoupper(trim($_GET["estado"] ?? ""));

if (!in_array($estadoFiltro, ["", "PAGADO", "PENDIENTE"], true)) {
    $estadoFiltro = "";
}

try {
    $tablaPagosExiste = (bool) $pdo->query("SHOW TABLES LIKE 'pagos'")->fetchColumn();

    if (!$tablaPagosExiste) {
        throw new Exception("La tabla pagos no existe.");
    }

    $totalPostulantes = (int) $pdo->query("SELECT COUNT(*) FROM postulantes")->fetchColumn();
    $totalPagaron = (int) $pdo->query(
        "SELECT COUNT(DISTINCT id_postulante) FROM pagos WHERE estado = 'PAGADO'"
    )->fetchColumn();
    $totalNoPagaron = max(0, $totalPostulantes - $totalPagaron);
    $totalRecaudado = (float) $pdo->query(
        "SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE estado = 'PAGADO'"
    )->fetchColumn();

    $porcentajePagaron = $totalPostulantes > 0
        ? (int) round(($totalPagaron / $totalPostulantes) * 100)
        : 0;
    $porcentajePendientes = max(0, 100 - $porcentajePagaron);

    $sql = "
        SELECT
            p.id_postulante,
            p.dni,
            p.codigo_postulante,
            p.apellido_paterno,
            p.apellido_materno,
            p.nombres,
            c.codigo AS codigo_carrera,
            c.nombre AS carrera,
            pa.id_pago,
            pa.codigo_recibo,
            pa.monto,
            pa.metodo_pago,
            pa.numero_operacion,
            pa.observacion,
            pa.estado AS estado_registro_pago,
            pa.fecha_pago,
            CASE WHEN pa.id_pago IS NOT NULL THEN 'PAGADO' ELSE 'PENDIENTE' END AS estado_pago
        FROM postulantes p
        INNER JOIN carreras c ON c.id_carrera = p.id_carrera
        LEFT JOIN pagos pa ON pa.id_pago = (
            SELECT MAX(pa2.id_pago)
            FROM pagos pa2
            WHERE pa2.id_postulante = p.id_postulante
              AND pa2.estado = 'PAGADO'
        )
        WHERE 1 = 1
    ";

    $parametros = [];

    if ($buscar !== "") {
        $sql .= "
            AND (
                p.dni LIKE :buscar_dni
                OR p.codigo_postulante LIKE :buscar_codigo
                OR p.apellido_paterno LIKE :buscar_paterno
                OR p.apellido_materno LIKE :buscar_materno
                OR p.nombres LIKE :buscar_nombres
                OR c.codigo LIKE :buscar_carrera_codigo
                OR c.nombre LIKE :buscar_carrera_nombre
                OR pa.codigo_recibo LIKE :buscar_recibo
                OR pa.numero_operacion LIKE :buscar_operacion
            )
        ";

        $valorBuscar = "%" . $buscar . "%";
        $parametros = [
            ":buscar_dni" => $valorBuscar,
            ":buscar_codigo" => $valorBuscar,
            ":buscar_paterno" => $valorBuscar,
            ":buscar_materno" => $valorBuscar,
            ":buscar_nombres" => $valorBuscar,
            ":buscar_carrera_codigo" => $valorBuscar,
            ":buscar_carrera_nombre" => $valorBuscar,
            ":buscar_recibo" => $valorBuscar,
            ":buscar_operacion" => $valorBuscar
        ];
    }

    if ($estadoFiltro === "PAGADO") {
        $sql .= " AND pa.id_pago IS NOT NULL ";
    } elseif ($estadoFiltro === "PENDIENTE") {
        $sql .= " AND pa.id_pago IS NULL ";
    }

    $sql .= " ORDER BY estado_pago ASC, p.id_postulante DESC ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $postulantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log("Estado de pagos: " . $error->getMessage());
    $totalPostulantes = 0;
    $totalPagaron = 0;
    $totalNoPagaron = 0;
    $totalRecaudado = 0;
    $porcentajePagaron = 0;
    $porcentajePendientes = 0;
    $postulantes = [];
    $_SESSION["error"] = $error->getMessage();
}

function pagoValorSesion(mixed $valor, string $predeterminado): string
{
    if (is_string($valor) || is_numeric($valor)) {
        $texto = trim((string) $valor);
        return $texto !== "" ? $texto : $predeterminado;
    }

    if (is_array($valor)) {
        foreach (["nombre", "nombre_completo", "usuario", "rol"] as $clave) {
            if (isset($valor[$clave]) && (is_string($valor[$clave]) || is_numeric($valor[$clave]))) {
                $texto = trim((string) $valor[$clave]);
                if ($texto !== "") {
                    return $texto;
                }
            }
        }
    }

    return $predeterminado;
}

$nombreUsuario = pagoValorSesion(
    $_SESSION["nombre_completo"] ?? $_SESSION["nombre"] ?? $_SESSION["usuario"] ?? null,
    "Usuario"
);
$rolUsuario = pagoValorSesion($_SESSION["rol"] ?? null, "Usuario");
$inicialUsuario = function_exists("mb_substr")
    ? mb_strtoupper(mb_substr($nombreUsuario, 0, 1))
    : strtoupper(substr($nombreUsuario, 0, 1));
require_once __DIR__ . '/../config/csrf.php';
?>

<?php
$tituloPagina = "Estado de Pagos";
require __DIR__ . "/../includes/header.php";
?>

<div class="container-fluid px-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= URL_BASE ?>dashboard/index.php">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Pagos</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-1"><i class="fa-regular fa-credit-card text-primary me-2"></i>Estado de Pagos</h1>
            <p class="text-secondary mb-0">Consulta, registra y administra los pagos sin pasar por una ventana intermedia.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= URL_BASE ?>pagos/estado.php" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate me-1"></i>Actualizar</a>
            <?php if (tienePermiso("pagos.crear") || esAdministrador()): ?>
                <a href="<?= URL_BASE ?>pagos/registrar.php" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i>Registrar pago</a>
            <?php endif; ?>
            <a href="<?= URL_BASE ?>reportes_avanzados/index.php" class="btn btn-outline-primary"><i class="fa-solid fa-chart-column me-1"></i>Reportes</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="d-flex justify-content-between"><div><span class="text-secondary">Postulantes</span><div class="fs-3 fw-bold mt-2"><?= $totalPostulantes ?></div></div><span class="kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-users"></i></span></div></div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="d-flex justify-content-between"><div><span class="text-secondary">Pagos confirmados</span><div class="fs-3 fw-bold mt-2"><?= $totalPagaron ?></div><small class="text-success"><?= $porcentajePagaron ?>% del total</small></div><span class="kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></span></div></div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="d-flex justify-content-between"><div><span class="text-secondary">Pendientes</span><div class="fs-3 fw-bold mt-2"><?= $totalNoPagaron ?></div><small class="text-warning"><?= $porcentajePendientes ?>% del total</small></div><span class="kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-clock"></i></span></div></div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="d-flex justify-content-between"><div><span class="text-secondary">Total recaudado</span><div class="fs-3 fw-bold mt-2">S/ <?= number_format($totalRecaudado, 2) ?></div><small class="text-secondary">Pagos confirmados</small></div><span class="kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-sack-dollar"></i></span></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="<?= URL_BASE ?>pagos/estado.php" class="row g-3 align-items-end">
                <div class="col-lg-7"><label for="buscar" class="form-label fw-semibold">Buscar</label><div class="input-group"><span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span><input type="search" class="form-control" name="buscar" id="buscar" value="<?= ePago($buscar) ?>" placeholder="DNI, código, nombre, carrera, recibo u operación"></div></div>
                <div class="col-lg-2"><label for="estado" class="form-label fw-semibold">Estado</label><select class="form-select" name="estado" id="estado"><option value="">Todos</option><option value="PAGADO" <?= $estadoFiltro === "PAGADO" ? "selected" : "" ?>>Pagado</option><option value="PENDIENTE" <?= $estadoFiltro === "PENDIENTE" ? "selected" : "" ?>>Pendiente</option></select></div>
                <div class="col-lg-3 d-flex gap-2"><button type="submit" class="btn btn-primary flex-fill"><i class="fa-solid fa-filter me-1"></i>Filtrar</button><a href="<?= URL_BASE ?>pagos/estado.php" class="btn btn-outline-secondary"><i class="fa-solid fa-eraser"></i></a></div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center"><h2 class="h5 mb-0 fw-bold">Listado de pagos</h2><span class="badge text-bg-primary rounded-pill"><?= count($postulantes) ?> registros</span></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaPagos">
                <thead class="table-light"><tr><th>#</th><th>DNI</th><th>Postulante</th><th>Carrera</th><th>Estado</th><th>Monto</th><th>Método</th><th>Fecha</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($postulantes as $indice => $fila): $nombre = trim($fila["apellido_paterno"] . " " . $fila["apellido_materno"] . ", " . $fila["nombres"]); ?>
                    <tr>
                        <td><?= $indice + 1 ?></td>
                        <td><span class="fw-semibold"><?= ePago($fila["dni"]) ?></span> <button type="button" class="btn btn-sm btn-link copy-button p-0 ms-1" data-copy="<?= ePago($fila["dni"]) ?>" title="Copiar DNI"><i class="fa-regular fa-copy"></i></button></td>
                        <td><div class="fw-semibold"><?= ePago($nombre) ?></div><small class="text-secondary"><?= ePago($fila["codigo_postulante"] ?? "") ?></small></td>
                        <td><div class="fw-semibold"><?= ePago($fila["codigo_carrera"]) ?></div><small class="text-secondary"><?= ePago($fila["carrera"]) ?></small></td>
                        <td><?php if ($fila["estado_pago"] === "PAGADO"): ?><span class="badge text-bg-success"><i class="fa-solid fa-circle-check me-1"></i>Pagado</span><?php else: ?><span class="badge text-bg-warning"><i class="fa-solid fa-clock me-1"></i>Pendiente</span><?php endif; ?></td>
                        <td class="fw-semibold"><?= $fila["estado_pago"] === "PAGADO" ? "S/ " . number_format((float)$fila["monto"], 2) : "—" ?></td>
                        <td><?= ePago($fila["metodo_pago"] ?? "—") ?></td>
                        <td><?= !empty($fila["fecha_pago"]) ? date("d/m/Y H:i", strtotime($fila["fecha_pago"])) : "—" ?></td>
                        <td><div class="d-flex justify-content-end flex-wrap gap-1">
                            <?php if ($fila["estado_pago"] === "PAGADO"): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= URL_BASE ?>pagos/comprobante.php?id=<?= (int)$fila["id_pago"] ?>" target="_blank" title="Comprobante"><i class="fa-solid fa-print"></i></a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= URL_BASE ?>pagos/editar.php?id=<?= (int)$fila["id_pago"] ?>" title="Editar"><i class="fa-solid fa-pen"></i></a>
                                <form action="<?= URL_BASE ?>pagos/eliminar.php" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de anular este pago?');"><?= csrfCampo() ?><input type="hidden" name="id_pago" value="<?= (int)$fila["id_pago"] ?>"><button type="submit" class="btn btn-sm btn-outline-danger" title="Anular"><i class="fa-solid fa-ban"></i></button></form>
                            <?php else: ?>
                                <a class="btn btn-sm btn-primary" href="<?= URL_BASE ?>pagos/registrar.php?dni=<?= urlencode($fila["dni"]) ?>"><i class="fa-solid fa-plus me-1"></i>Registrar</a>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$postulantes): ?><tr><td colspan="9" class="text-center py-5 text-secondary"><i class="fa-regular fa-folder-open fa-2x d-block mb-2"></i>No existen registros para mostrar.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.kpi-icon{width:48px;height:48px;border-radius:14px;display:inline-flex;align-items:center;justify-content:center;font-size:1.25rem}.table td,.table th{padding:.9rem .75rem}.breadcrumb a{text-decoration:none}
</style>
<script>
document.querySelectorAll('.copy-button').forEach((button)=>button.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(button.dataset.copy);button.innerHTML='<i class="fa-solid fa-check text-success"></i>';setTimeout(()=>button.innerHTML='<i class="fa-regular fa-copy"></i>',900)}catch(e){}}));
</script>
<?php require __DIR__ . "/../includes/footer.php"; ?>
