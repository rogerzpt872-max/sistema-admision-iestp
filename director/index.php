<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: director/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1); $tituloPagina='Panel del Director'; require_once __DIR__.'/../includes/header.php'; exigirPermiso('director.ver'); require_once __DIR__.'/../config/conexion.php';
$pdo=Conexion::obtener();
$k=$pdo->query("SELECT COUNT(*) total,SUM(estado_postulacion='ADMITIDO') admitidos,SUM(estado_postulacion='NO ADMITIDO') no_admitidos FROM postulantes WHERE estado=1")->fetch();
$demanda=$pdo->query("SELECT c.nombre,c.vacantes,COUNT(p.id_postulante) postulantes,SUM(p.estado_postulacion='ADMITIDO') admitidos FROM carreras c LEFT JOIN postulantes p ON p.id_carrera=c.id_carrera AND p.estado=1 GROUP BY c.id_carrera ORDER BY postulantes DESC")->fetchAll();
$anual=$pdo->query("SELECT YEAR(fecha_registro) anio,COUNT(*) total,SUM(estado_postulacion='ADMITIDO') admitidos FROM postulantes GROUP BY YEAR(fecha_registro) ORDER BY anio")->fetchAll();
$total=(int)($k['total']??0); $porcentaje=$total?round(((int)$k['admitidos']/$total)*100,1):0;
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h2 mb-1">Panel del Director</h1><p class="text-muted mb-0">Indicadores institucionales y comparación histórica.</p></div><a class="btn btn-outline-primary" href="<?=URL_BASE?>reportes_avanzados/index.php"><i class="fa-solid fa-file-export"></i> Exportar</a></div>
<div class="row g-3 mb-4"><div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body"><small>Total postulantes</small><div class="display-6"><?=$total?></div></div></div></div><div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body"><small>Ingresantes</small><div class="display-6"><?=(int)$k['admitidos']?></div></div></div></div><div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body"><small>No ingresantes</small><div class="display-6"><?=(int)$k['no_admitidos']?></div></div></div></div><div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body"><small>Porcentaje de ingreso</small><div class="display-6"><?=$porcentaje?>%</div></div></div></div></div>
<div class="row g-4"><div class="col-lg-7"><div class="card shadow-sm"><div class="card-header fw-bold">Ranking de carreras</div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>#</th><th>Carrera</th><th>Postulantes</th><th>Vacantes</th><th>Admitidos</th></tr></thead><tbody><?php foreach($demanda as $i=>$d):?><tr><td><?=$i+1?></td><td><?=htmlspecialchars($d['nombre'])?></td><td><?=$d['postulantes']?></td><td><?=$d['vacantes']?></td><td><?=$d['admitidos']?></td></tr><?php endforeach;?></tbody></table></div></div></div><div class="col-lg-5"><div class="card shadow-sm"><div class="card-header fw-bold">Comparación por años</div><div class="card-body"><canvas id="graficoAnual"></canvas></div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script><script>new Chart(document.getElementById('graficoAnual'),{type:'bar',data:{labels:<?=json_encode(array_column($anual,'anio'))?>,datasets:[{label:'Postulantes',data:<?=json_encode(array_map('intval',array_column($anual,'total')))?>},{label:'Ingresantes',data:<?=json_encode(array_map('intval',array_column($anual,'admitidos')))?>}]},options:{responsive:true}});</script>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
