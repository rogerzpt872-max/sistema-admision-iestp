<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_pagos_pdf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__.'/config/auth.php'; require_once __DIR__.'/config/permisos.php'; require_once __DIR__.'/config/conexion.php'; require_once __DIR__.'/reportes_lib/plantilla_html.php';
verificarSesion(); exigirPermiso('reportes.ver'); $pdo=Conexion::obtener();
$desde=$_GET['desde']??date('Y-m-01');$hasta=$_GET['hasta']??date('Y-m-d');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$desde))$desde=date('Y-m-01');if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$hasta))$hasta=date('Y-m-d');
$sql="SELECT pg.codigo_recibo,p.dni,CONCAT(p.apellido_paterno,' ',p.apellido_materno,', ',p.nombres) postulante,c.codigo carrera,pg.monto,pg.metodo_pago,pg.estado,pg.fecha_pago FROM pagos pg INNER JOIN postulantes p ON p.id_postulante=pg.id_postulante INNER JOIN carreras c ON c.id_carrera=p.id_carrera WHERE DATE(pg.fecha_pago) BETWEEN ? AND ? ORDER BY pg.fecha_pago DESC";
$st=$pdo->prepare($sql);$st->execute([$desde,$hasta]);$filas=$st->fetchAll(PDO::FETCH_ASSOC);$total=0.0;$pagados=0;$pend=0;$anulados=0;foreach($filas as $r){$es=mb_strtoupper((string)$r['estado'],'UTF-8');if($es==='PAGADO'){$pagados++;$total+=(float)$r['monto'];}elseif($es==='ANULADO')$anulados++;else$pend++;}
reporteInicio($pdo,'REPORTE DE PAGOS Y RECAUDACIÓN','config','Periodo: '.date('d/m/Y',strtotime($desde)).' al '.date('d/m/Y',strtotime($hasta)));
?>
<div class="tabla-wrap"><table><colgroup><col style="width:4%"><col style="width:13%"><col style="width:9%"><col style="width:27%"><col style="width:8%"><col style="width:10%"><col style="width:10%"><col style="width:9%"><col style="width:10%"></colgroup><thead><tr><th>N.º</th><th>RECIBO</th><th>DNI</th><th>POSTULANTE</th><th>CARRERA</th><th>MONTO</th><th>MÉTODO</th><th>ESTADO</th><th>FECHA</th></tr></thead><tbody>
<?php if(!$filas):?><tr><td colspan="9" class="vacio">No existen pagos en el periodo seleccionado.</td></tr><?php endif;?>
<?php foreach($filas as $i=>$r):$es=mb_strtoupper((string)$r['estado'],'UTF-8');$cl=$es==='PAGADO'?'ok':($es==='ANULADO'?'no':'info');?><tr><td class="centrar"><?=$i+1?></td><td class="centrar"><?=e($r['codigo_recibo'])?></td><td class="centrar"><?=e($r['dni'])?></td><td><?=e(mb_strtoupper($r['postulante'],'UTF-8'))?></td><td class="centrar"><?=e($r['carrera'])?></td><td class="derecha negrita">S/ <?=number_format((float)$r['monto'],2)?></td><td class="centrar"><?=e($r['metodo_pago'])?></td><td class="centrar"><span class="badge <?=$cl?>"><?=e($r['estado'])?></span></td><td class="centrar"><?=date('d/m/Y H:i',strtotime($r['fecha_pago']))?></td></tr><?php endforeach;?></tbody></table></div>
<?php reporteFin(count($filas),'TOTAL DE MOVIMIENTOS');
