<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: caja/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);
$tituloPagina = 'Historial de caja';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/permisos.php';
exigirPermiso('caja.ver');
$pdo = Conexion::obtener();
$desde = (string)($_GET['desde'] ?? date('Y-m-01'));
$hasta = (string)($_GET['hasta'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$desde)) $desde=date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$hasta)) $hasta=date('Y-m-d');
$stmt=$pdo->prepare("SELECT c.*,COALESCE(u.nombre_completo,'Sin responsable') responsable FROM cierres_caja c LEFT JOIN usuarios u ON u.id_usuario=c.id_usuario WHERE c.fecha BETWEEN ? AND ? ORDER BY c.fecha DESC,c.id_cierre DESC");
$stmt->execute([$desde,$hasta]); $cierres=$stmt->fetchAll(PDO::FETCH_ASSOC);
$res=$pdo->prepare("SELECT COUNT(*) operaciones,COALESCE(SUM(monto),0) total FROM pagos WHERE estado='PAGADO' AND DATE(fecha_pago) BETWEEN ? AND ?");$res->execute([$desde,$hasta]);$r=$res->fetch(PDO::FETCH_ASSOC);
$dif=array_sum(array_map(fn($x)=>(float)$x['diferencia'],$cierres));
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h2 mb-1">Historial de caja</h1><p class="text-secondary mb-0">Control de cierres y diferencias por periodo.</p></div><a class="btn btn-primary" href="<?= URL_BASE ?>caja/cierre.php"><i class="fa-solid fa-cash-register me-1"></i>Cerrar caja</a></div>
<form class="card card-body shadow-sm border-0 mb-4" method="get"><div class="row g-3 align-items-end"><div class="col-md-4"><label class="form-label">Desde</label><input class="form-control" type="date" name="desde" value="<?= htmlspecialchars($desde) ?>"></div><div class="col-md-4"><label class="form-label">Hasta</label><input class="form-control" type="date" name="hasta" value="<?= htmlspecialchars($hasta) ?>"></div><div class="col-md-4"><button class="btn btn-primary w-100">Consultar</button></div></div></form>
<div class="row g-3 mb-4"><div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-secondary">Operaciones pagadas</small><div class="h3 mb-0"><?= (int)$r['operaciones'] ?></div></div></div></div><div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-secondary">Recaudación</small><div class="h3 mb-0">S/ <?= number_format((float)$r['total'],2) ?></div></div></div></div><div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-secondary">Diferencia acumulada</small><div class="h3 mb-0 <?= abs($dif)<0.01?'text-success':'text-danger' ?>">S/ <?= number_format($dif,2) ?></div></div></div></div></div>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Fecha</th><th>Ingresos</th><th>Contado</th><th>Diferencia</th><th>Responsable</th><th>Estado</th><th>Observación</th></tr></thead><tbody><?php foreach($cierres as $c): ?><tr><td><?= date('d/m/Y',strtotime($c['fecha'])) ?></td><td>S/ <?= number_format((float)$c['ingresos'],2) ?></td><td>S/ <?= number_format((float)$c['monto_final'],2) ?></td><td class="fw-semibold <?= abs((float)$c['diferencia'])<0.01?'text-success':'text-danger' ?>">S/ <?= number_format((float)$c['diferencia'],2) ?></td><td><?= htmlspecialchars($c['responsable']) ?></td><td><span class="badge <?= $c['estado']==='CERRADO'?'text-bg-success':'text-bg-warning' ?>"><?= htmlspecialchars($c['estado']) ?></span></td><td><?= htmlspecialchars((string)($c['observacion']??'')) ?></td></tr><?php endforeach; ?><?php if(!$cierres): ?><tr><td colspan="7" class="text-center py-5 text-secondary">No hay cierres en el periodo.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
