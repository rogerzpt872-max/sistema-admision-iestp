<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__.'/config/auth.php';require_once __DIR__.'/config/permisos.php';require_once __DIR__.'/config/conexion.php';
verificarSesion();exigirPermiso('reportes.ver');$pdo=Conexion::obtener();
$stats=['postulantes'=>0,'evaluados'=>0,'pagos'=>0.0,'carreras'=>0];
try{
$stats['postulantes']=(int)$pdo->query("SELECT COUNT(*) FROM postulantes WHERE estado=1")->fetchColumn();
$stats['evaluados']=(int)$pdo->query("SELECT COUNT(*) FROM examenes")->fetchColumn();
$stats['pagos']=(float)$pdo->query("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE estado='PAGADO'")->fetchColumn();
$stats['carreras']=(int)$pdo->query("SELECT COUNT(*) FROM carreras WHERE estado=1")->fetchColumn();
}catch(Throwable $e){error_log($e->getMessage());}
require __DIR__.'/includes/header.php';
?>
<style>
.report-page{max-width:1400px;margin:auto}.report-hero{display:flex;justify-content:space-between;gap:18px;align-items:center;margin-bottom:22px}.report-hero h1{margin:0;font-size:1.8rem}.report-hero p{margin:5px 0 0;color:#64748b}.report-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}.report-stat,.report-card{background:var(--card-bg,#fff);border:1px solid #dbe5f1;border-radius:16px;box-shadow:0 8px 24px rgba(23,52,86,.06)}.report-stat{padding:15px 17px}.report-stat span{font-size:.82rem;color:#64748b}.report-stat strong{display:block;margin-top:5px;font-size:1.35rem;color:#0f2b55}.report-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.report-card{padding:20px}.report-card-head{display:flex;align-items:center;gap:13px;margin-bottom:12px}.report-icon{width:46px;height:46px;border-radius:13px;background:#eaf2ff;color:#0d6efd;display:grid;place-items:center;font-size:1.25rem}.report-card h3{margin:0;font-size:1.08rem}.report-card p{margin:4px 0 0;color:#64748b;font-size:.9rem}.report-actions{display:flex;flex-wrap:wrap;gap:9px;margin-top:15px}.report-actions a{flex:1;min-width:130px}.period-box{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}.period-box label{font-size:.75rem;color:#64748b}.period-box input{width:100%;border:1px solid #d5dfeb;border-radius:9px;padding:8px}.report-wide{grid-column:1/-1}@media(max-width:900px){.report-stats,.report-grid{grid-template-columns:1fr 1fr}}@media(max-width:600px){.report-stats,.report-grid{grid-template-columns:1fr}.report-hero{align-items:flex-start}.report-wide{grid-column:auto}}
</style>
<section class="report-page">
<div class="report-hero"><div><h1><i class="fa-solid fa-chart-column"></i> Centro de Reportes</h1><p>Reportes institucionales correctos, ordenados y listos para imprimir o descargar.</p></div></div>
<div class="report-stats"><div class="report-stat"><span>Postulantes activos</span><strong><?=$stats['postulantes']?></strong></div><div class="report-stat"><span>Evaluaciones</span><strong><?=$stats['evaluados']?></strong></div><div class="report-stat"><span>Total recaudado</span><strong>S/ <?=number_format($stats['pagos'],2)?></strong></div><div class="report-stat"><span>Carreras activas</span><strong><?=$stats['carreras']?></strong></div></div>
<div class="report-grid">
<?php $cards=[
['Postulantes','Listado general con DNI, carrera, estado y fecha.','fa-users','reporte_postulantes_pdf.php','reporte_postulantes_excel.php'],
['Resultados','Puntajes, resultados y fecha de evaluación.','fa-file-signature','reporte_resultados_pdf.php','reporte_resultados_excel.php'],
['Carreras y vacantes','Resumen de postulantes, evaluados, admitidos y cupos.','fa-building-columns','reporte_carreras_pdf.php','reporte_carreras_excel.php']];foreach($cards as $c):?>
<article class="report-card"><div class="report-card-head"><div class="report-icon"><i class="fa-solid <?=$c[2]?>"></i></div><div><h3><?=htmlspecialchars($c[0])?></h3><p><?=htmlspecialchars($c[1])?></p></div></div><div class="report-actions"><a target="_blank" class="btn btn-danger" href="<?=URL_BASE.$c[3]?>"><i class="fa-solid fa-file-pdf"></i> PDF real</a><a class="btn btn-success" href="<?=URL_BASE.$c[4]?>"><i class="fa-solid fa-file-excel"></i> Excel</a></div></article>
<?php endforeach;?>
<article class="report-card"><div class="report-card-head"><div class="report-icon"><i class="fa-solid fa-money-bill-transfer"></i></div><div><h3>Pagos y recaudación</h3><p>Movimientos de pagos filtrados por periodo.</p></div></div><div class="period-box"><label>Desde<input type="date" id="rpDesde" value="<?=date('Y-m-01')?>"></label><label>Hasta<input type="date" id="rpHasta" value="<?=date('Y-m-d')?>"></label></div><div class="report-actions"><a id="rpPdf" target="_blank" class="btn btn-danger" href="#"><i class="fa-solid fa-file-pdf"></i> PDF</a><a id="rpExcel" class="btn btn-success" href="#"><i class="fa-solid fa-file-excel"></i> Excel</a></div></article>
<article class="report-card"><div class="report-card-head"><div class="report-icon"><i class="fa-solid fa-shield-halved"></i></div><div><h3>Auditoría</h3><p>Acciones de usuarios, dirección IP y fecha.</p></div></div><div class="period-box"><label>Desde<input type="date" id="raDesde" value="<?=date('Y-m-01')?>"></label><label>Hasta<input type="date" id="raHasta" value="<?=date('Y-m-d')?>"></label></div><div class="report-actions"><a id="raPdf" target="_blank" class="btn btn-danger" href="#"><i class="fa-solid fa-file-pdf"></i> PDF</a><a id="raExcel" class="btn btn-success" href="#"><i class="fa-solid fa-file-csv"></i> Excel/CSV</a><a class="btn btn-outline-primary" href="<?=URL_BASE?>auditoria/index.php"><i class="fa-solid fa-eye"></i> Ver historial</a></div></article>
<?php if (($_SESSION['rol'] ?? '') === 'Administrador'): ?><article class="report-card"><div class="report-card-head"><div class="report-icon"><i class="fa-solid fa-users-gear"></i></div><div><h3>Usuarios del sistema</h3><p>Usuarios, roles, estado y último acceso.</p></div></div><div class="report-actions"><a target="_blank" class="btn btn-danger" href="<?=URL_BASE?>reporte_usuarios_pdf.php"><i class="fa-solid fa-file-pdf"></i> PDF</a><a class="btn btn-success" href="<?=URL_BASE?>reporte_usuarios_excel.php"><i class="fa-solid fa-file-csv"></i> Excel/CSV</a><a class="btn btn-outline-primary" href="<?=URL_BASE?>usuarios/listar.php"><i class="fa-solid fa-user-gear"></i> Administrar</a></div></article><?php endif; ?>
<article class="report-card report-wide"><div class="report-card-head"><div class="report-icon"><i class="fa-solid fa-filter"></i></div><div><h3>Reportes avanzados</h3><p>Filtre postulantes por carrera, estado, sexo, edad y rango de fechas.</p></div></div><div class="report-actions"><a class="btn btn-primary" href="<?=URL_BASE?>reportes_avanzados/index.php"><i class="fa-solid fa-sliders"></i> Abrir filtros avanzados</a><a class="btn btn-outline-primary" href="<?=URL_BASE?>reportes_carreras/index.php"><i class="fa-solid fa-ranking-star"></i> Ranking por carrera</a></div></article>
</div></section>
<script>
(function(){const d=document.getElementById('rpDesde'),h=document.getElementById('rpHasta'),p=document.getElementById('rpPdf'),e=document.getElementById('rpExcel');function u(){const q='?desde='+encodeURIComponent(d.value)+'&hasta='+encodeURIComponent(h.value);p.href='<?=URL_BASE?>reporte_pagos_pdf.php'+q;e.href='<?=URL_BASE?>reporte_pagos_excel.php'+q;}d.addEventListener('change',u);h.addEventListener('change',u);u();const ad=document.getElementById('raDesde'),ah=document.getElementById('raHasta'),ae=document.getElementById('raExcel'),ap=document.getElementById('raPdf');function au(){const q='?desde='+encodeURIComponent(ad.value)+'&hasta='+encodeURIComponent(ah.value);if(ae){ae.href='<?=URL_BASE?>reporte_auditoria_excel.php'+q;}if(ap){ap.href='<?=URL_BASE?>reporte_auditoria_pdf.php'+q;}}if(ad&&ah){ad.addEventListener('change',au);ah.addEventListener('change',au);au();}})();
</script>
<?php require __DIR__.'/includes/footer.php'; ?>
