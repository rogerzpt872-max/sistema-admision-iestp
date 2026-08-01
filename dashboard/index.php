<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: dashboard/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/permisos.php';

verificarSesion();

if (!tienePermiso('dashboard.ver') && !esAdministrador()) {
    accesoDenegado();
}

$pdo = Conexion::obtener();

function dashboardEscapar(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function dashboardExisteTabla(PDO $pdo, string $tabla): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$tabla]);
    return (int) $stmt->fetchColumn() > 0;
}

$datos = [
    'postulantes' => 0,
    'hoy' => 0,
    'admitidos' => 0,
    'evaluados' => 0,
    'recaudado_hoy' => 0.0,
    'recaudado_mes' => 0.0,
    'vacantes' => 0,
    'ocupacion' => 0,
];
$ultimosPostulantes = [];
$ultimosPagos = [];
$periodo = date('Y');
$estadoProceso = 'SIN CONFIGURAR';
$moneda = 'S/';

try {
    $datos['postulantes'] = (int) $pdo->query('SELECT COUNT(*) FROM postulantes WHERE estado = 1')->fetchColumn();
    $datos['hoy'] = (int) $pdo->query('SELECT COUNT(*) FROM postulantes WHERE estado = 1 AND DATE(fecha_registro) = CURDATE()')->fetchColumn();
    $datos['admitidos'] = (int) $pdo->query("SELECT COUNT(*) FROM postulantes WHERE estado = 1 AND estado_postulacion = 'ADMITIDO'")->fetchColumn();
    $datos['evaluados'] = (int) $pdo->query('SELECT COUNT(DISTINCT id_postulante) FROM examenes')->fetchColumn();
    $datos['vacantes'] = (int) $pdo->query('SELECT COALESCE(SUM(vacantes),0) FROM carreras WHERE estado = 1')->fetchColumn();
    $datos['ocupacion'] = $datos['vacantes'] > 0 ? min(100, (int) round(($datos['admitidos'] / $datos['vacantes']) * 100)) : 0;

    $configuracion = $pdo->query('SELECT periodo_admision, estado_proceso, moneda FROM configuracion ORDER BY id_configuracion LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
    $periodo = (string) ($configuracion['periodo_admision'] ?? $periodo);
    $estadoProceso = (string) ($configuracion['estado_proceso'] ?? $estadoProceso);
    $moneda = (string) ($configuracion['moneda'] ?? $moneda);

    $ultimosPostulantes = $pdo->query(
        "SELECT p.codigo_postulante, p.dni, p.apellido_paterno, p.apellido_materno, p.nombres,
                p.estado_postulacion, p.fecha_registro, c.codigo AS carrera
         FROM postulantes p
         INNER JOIN carreras c ON c.id_carrera = p.id_carrera
         WHERE p.estado = 1
         ORDER BY p.fecha_registro DESC, p.id_postulante DESC
         LIMIT 6"
    )->fetchAll(PDO::FETCH_ASSOC);

    if (dashboardExisteTabla($pdo, 'pagos')) {
        $datos['recaudado_hoy'] = (float) $pdo->query("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE estado='PAGADO' AND DATE(fecha_pago)=CURDATE()")->fetchColumn();
        $datos['recaudado_mes'] = (float) $pdo->query("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE estado='PAGADO' AND YEAR(fecha_pago)=YEAR(CURDATE()) AND MONTH(fecha_pago)=MONTH(CURDATE())")->fetchColumn();
        $ultimosPagos = $pdo->query(
            "SELECT pg.codigo_recibo, pg.monto, pg.metodo_pago, pg.fecha_pago,
                    CONCAT(p.apellido_paterno, ' ', p.apellido_materno, ', ', p.nombres) AS postulante
             FROM pagos pg
             INNER JOIN postulantes p ON p.id_postulante = pg.id_postulante
             WHERE pg.estado = 'PAGADO'
             ORDER BY pg.fecha_pago DESC, pg.id_pago DESC
             LIMIT 6"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $error) {
    error_log('Dashboard principal: ' . $error->getMessage());
}

$tituloPagina = 'Dashboard ejecutivo';
require __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-v1058" data-dashboard-endpoint="<?= URL_BASE ?>dashboard/datos.php" data-moneda="<?= dashboardEscapar($moneda) ?>">
    <section class="app-page-heading">
        <div>
            <div class="app-breadcrumb"><i class="fa-solid fa-house"></i><span>Inicio</span><i class="fa-solid fa-chevron-right"></i><strong>Dashboard</strong></div>
            <h1><i class="fa-solid fa-chart-line"></i> Dashboard ejecutivo</h1>
            <p>Indicadores del proceso de admisión <?= dashboardEscapar($periodo) ?>.</p>
        </div>
        <div class="app-heading-actions">
            <?php if (tienePermiso('postulantes.crear')): ?>
                <a class="btn btn-primary" href="<?= URL_BASE ?>postulantes/registrar.php"><i class="fa-solid fa-user-plus"></i> Nuevo postulante</a>
            <?php endif; ?>
            <?php if (tienePermiso('pagos.crear')): ?>
                <a class="btn btn-outline-primary" href="<?= URL_BASE ?>pagos/registrar.php"><i class="fa-solid fa-money-check-dollar"></i> Registrar pago</a>
            <?php endif; ?>
        </div>
    </section>

    <div class="dashboard-toolbar">
        <div>
            <strong><i class="fa-solid fa-signal me-2 text-success"></i>Proceso <?= dashboardEscapar($estadoProceso) ?></strong>
            <small class="d-block" data-dashboard-updated>Actualizando indicadores…</small>
        </div>
        <button class="btn btn-sm btn-outline-primary" type="button" data-dashboard-refresh><i class="fa-solid fa-rotate"></i> Actualizar</button>
    </div>

    <div class="row g-4 mb-4">
        <?php
        $kpis = [
            ['Postulantes', 'postulantes', $datos['postulantes'], '', 'fa-users', 'primary'],
            ['Registrados hoy', 'hoy', $datos['hoy'], '', 'fa-calendar-day', 'info'],
            ['Admitidos', 'admitidos', $datos['admitidos'], '', 'fa-circle-check', 'success'],
            ['Evaluados', 'evaluados', $datos['evaluados'], '', 'fa-file-pen', 'warning'],
            ['Recaudado hoy', 'recaudado_hoy', $datos['recaudado_hoy'], $moneda . ' ', 'fa-sack-dollar', 'success'],
            ['Recaudación mensual', 'recaudado_mes', $datos['recaudado_mes'], $moneda . ' ', 'fa-chart-column', 'primary'],
            ['Vacantes totales', 'vacantes', $datos['vacantes'], '', 'fa-chair', 'info'],
            ['Ocupación', 'ocupacion', $datos['ocupacion'], '%', 'fa-gauge-high', 'warning'],
        ];
        foreach ($kpis as [$titulo, $clave, $valor, $unidad, $icono, $tono]):
            $esMoneda = str_starts_with($clave, 'recaudado');
            $salida = $esMoneda ? $moneda . ' ' . number_format((float) $valor, 2) : number_format((int) $valor) . $unidad;
        ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="app-stat-card app-stat-<?= dashboardEscapar($tono) ?> dashboard-kpi">
                    <span class="app-stat-icon"><i class="fa-solid <?= dashboardEscapar($icono) ?>"></i></span>
                    <span class="app-stat-copy"><small><?= dashboardEscapar($titulo) ?></small><strong data-kpi="<?= dashboardEscapar($clave) ?>"><?= dashboardEscapar($salida) ?></strong><em>Información en tiempo real</em></span>
                </article>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <section class="app-panel h-100">
                <header class="app-panel-header"><div><span class="app-panel-icon"><i class="fa-solid fa-building-columns"></i></span><div><h2>Demanda por carrera</h2><p>Cantidad de postulantes registrados</p></div></div></header>
                <div class="app-panel-body"><div class="dashboard-chart"><canvas id="chartCarreras" aria-label="Gráfico de postulantes por carrera"></canvas></div></div>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="app-panel h-100">
                <header class="app-panel-header"><div><span class="app-panel-icon"><i class="fa-solid fa-trophy"></i></span><div><h2>Estado de postulaciones</h2><p>Registrados, evaluados y resultados</p></div></div></header>
                <div class="app-panel-body"><div class="dashboard-chart dashboard-chart-sm"><canvas id="chartResultados" aria-label="Gráfico de estados de postulación"></canvas></div></div>
            </section>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-5">
            <section class="app-panel h-100">
                <header class="app-panel-header"><div><span class="app-panel-icon"><i class="fa-solid fa-venus-mars"></i></span><div><h2>Distribución por sexo</h2><p>Composición de postulantes</p></div></div></header>
                <div class="app-panel-body"><div class="dashboard-chart dashboard-chart-sm"><canvas id="chartGenero" aria-label="Gráfico de distribución por sexo"></canvas></div></div>
            </section>
        </div>
        <div class="col-xl-7">
            <section class="app-panel h-100">
                <header class="app-panel-header"><div><span class="app-panel-icon"><i class="fa-solid fa-coins"></i></span><div><h2>Recaudación de los últimos seis meses</h2><p>Solo pagos confirmados</p></div></div></header>
                <div class="app-panel-body"><div class="dashboard-chart dashboard-chart-sm"><canvas id="chartRecaudacion" aria-label="Gráfico de recaudación mensual"></canvas></div></div>
            </section>
        </div>
    </div>

    <section class="app-panel mb-4">
        <header class="app-panel-header"><div><span class="app-panel-icon"><i class="fa-solid fa-list-check"></i></span><div><h2>Ocupación por carrera</h2><p>Postulantes, admitidos y vacantes disponibles</p></div></div><a class="btn btn-sm btn-light" href="<?= URL_BASE ?>carreras/listar.php">Gestionar carreras</a></header>
        <div class="table-responsive">
            <table class="table app-table align-middle mb-0">
                <thead><tr><th>Carrera</th><th class="text-center">Postulantes</th><th class="text-center">Admitidos</th><th class="text-center">Vacantes</th><th>Ocupación</th></tr></thead>
                <tbody data-career-table><tr><td colspan="5" class="text-center py-4 text-muted">Cargando datos…</td></tr></tbody>
            </table>
        </div>
    </section>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <section class="app-panel h-100">
                <header class="app-panel-header"><div><span class="app-panel-icon"><i class="fa-solid fa-user-clock"></i></span><div><h2>Últimos postulantes</h2><p>Registros recientes del sistema</p></div></div><a class="btn btn-sm btn-light" href="<?= URL_BASE ?>postulantes/listar.php">Ver todos</a></header>
                <div class="table-responsive"><table class="table app-table align-middle mb-0"><thead><tr><th>Postulante</th><th>Carrera</th><th>Estado</th><th>Registro</th></tr></thead><tbody>
                <?php if (!$ultimosPostulantes): ?><tr><td colspan="4" class="text-center py-5 text-muted">No existen postulantes registrados.</td></tr><?php else: foreach ($ultimosPostulantes as $fila): ?>
                    <tr><td><strong><?= dashboardEscapar($fila['apellido_paterno'] . ' ' . $fila['apellido_materno'] . ', ' . $fila['nombres']) ?></strong><small class="d-block text-muted"><?= dashboardEscapar($fila['codigo_postulante'] ?: $fila['dni']) ?></small></td><td><span class="badge text-bg-light"><?= dashboardEscapar($fila['carrera']) ?></span></td><td><?= dashboardEscapar($fila['estado_postulacion']) ?></td><td><?= dashboardEscapar(date('d/m/Y H:i', strtotime((string) $fila['fecha_registro']))) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody></table></div>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="app-panel h-100">
                <header class="app-panel-header"><div><span class="app-panel-icon"><i class="fa-solid fa-receipt"></i></span><div><h2>Últimos pagos</h2><p>Operaciones confirmadas</p></div></div><a class="btn btn-sm btn-light" href="<?= URL_BASE ?>pagos/estado.php">Ver todos</a></header>
                <div class="table-responsive"><table class="table app-table align-middle mb-0"><thead><tr><th>Postulante</th><th>Método</th><th class="text-end">Monto</th></tr></thead><tbody>
                <?php if (!$ultimosPagos): ?><tr><td colspan="3" class="text-center py-5 text-muted">No existen pagos recientes.</td></tr><?php else: foreach ($ultimosPagos as $fila): ?>
                    <tr><td><strong><?= dashboardEscapar($fila['postulante']) ?></strong><small class="d-block text-muted"><?= dashboardEscapar($fila['codigo_recibo']) ?></small></td><td><?= dashboardEscapar($fila['metodo_pago']) ?></td><td class="text-end fw-bold"><?= dashboardEscapar($moneda) ?> <?= number_format((float) $fila['monto'], 2) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody></table></div>
            </section>
        </div>
    </div>

    <section class="app-panel mb-2">
        <header class="app-panel-header"><div><span class="app-panel-icon"><i class="fa-solid fa-bolt"></i></span><div><h2>Accesos rápidos</h2><p>Operaciones frecuentes según tus permisos</p></div></div></header>
        <div class="app-panel-body dashboard-quick-actions">
            <?php if (tienePermiso('postulantes.crear')): ?><a href="<?= URL_BASE ?>postulantes/registrar.php"><i class="fa-solid fa-user-plus"></i><span>Registrar postulante</span></a><?php endif; ?>
            <?php if (tienePermiso('pagos.crear')): ?><a href="<?= URL_BASE ?>pagos/registrar.php"><i class="fa-solid fa-money-bill-transfer"></i><span>Registrar pago</span></a><?php endif; ?>
            <?php if (tienePermiso('resultados.crear')): ?><a href="<?= URL_BASE ?>resultados/registrar.php"><i class="fa-solid fa-file-pen"></i><span>Registrar resultado</span></a><?php endif; ?>
            <?php if (tienePermiso('postulantes.carnet') || tienePermiso('carnets.ver')): ?><a href="<?= URL_BASE ?>carnets/index.php"><i class="fa-solid fa-id-card"></i><span>Generar carnet</span></a><?php endif; ?>
            <?php if (tienePermiso('reportes.ver')): ?><a href="<?= URL_BASE ?>reportes.php"><i class="fa-solid fa-file-pdf"></i><span>Centro de reportes</span></a><?php endif; ?>
            <?php if (tienePermiso('caja.cerrar')): ?><a href="<?= URL_BASE ?>caja/index.php"><i class="fa-solid fa-cash-register"></i><span>Control de caja</span></a><?php endif; ?>
            <?php if (esAdministrador()): ?><a href="<?= URL_BASE ?>usuarios/listar.php"><i class="fa-solid fa-users-gear"></i><span>Gestionar usuarios</span></a><?php endif; ?>
            <?php if (tienePermiso('auditoria.ver')): ?><a href="<?= URL_BASE ?>auditoria/index.php"><i class="fa-solid fa-clipboard-list"></i><span>Revisar auditoría</span></a><?php endif; ?>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= URL_BASE ?>assets/js/dashboard.js?v=<?= rawurlencode((string) filemtime(__DIR__ . '/../assets/js/dashboard.js')) ?>"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
