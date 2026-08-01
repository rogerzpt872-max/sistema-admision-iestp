<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_pagos_excel.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__.'/config/auth.php';require_once __DIR__.'/config/permisos.php';require_once __DIR__.'/config/conexion.php';
verificarSesion();exigirPermiso('reportes.ver');$pdo=Conexion::obtener();
$desde=$_GET['desde']??date('Y-m-01');$hasta=$_GET['hasta']??date('Y-m-d');
$st=$pdo->prepare("SELECT pg.codigo_recibo,p.dni,CONCAT(p.apellido_paterno,' ',p.apellido_materno,', ',p.nombres) postulante,c.nombre carrera,pg.monto,pg.metodo_pago,pg.numero_operacion,pg.estado,pg.fecha_pago FROM pagos pg INNER JOIN postulantes p ON p.id_postulante=pg.id_postulante INNER JOIN carreras c ON c.id_carrera=p.id_carrera WHERE DATE(pg.fecha_pago) BETWEEN ? AND ? ORDER BY pg.fecha_pago DESC");$st->execute([$desde,$hasta]);$rows=$st->fetchAll(PDO::FETCH_ASSOC);
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');header('Content-Disposition: attachment; filename="reporte_pagos_'.date('Ymd_His').'.xls"');header('Pragma: no-cache');echo "\xEF\xBB\xBF";
?><table border="1"><tr style="background:#07549a;color:#fff"><th colspan="10">IESTP HUANCANÉ - REPORTE DE PAGOS (<?=htmlspecialchars($desde)?> AL <?=htmlspecialchars($hasta)?>)</th></tr><tr><th>#</th><th>Recibo</th><th>DNI</th><th>Postulante</th><th>Carrera</th><th>Monto</th><th>Método</th><th>Operación</th><th>Estado</th><th>Fecha</th></tr><?php foreach($rows as $i=>$r):?><tr><td><?=$i+1?></td><td><?=htmlspecialchars($r['codigo_recibo'])?></td><td><?=htmlspecialchars($r['dni'])?></td><td><?=htmlspecialchars($r['postulante'])?></td><td><?=htmlspecialchars($r['carrera'])?></td><td><?=number_format((float)$r['monto'],2)?></td><td><?=htmlspecialchars($r['metodo_pago'])?></td><td><?=htmlspecialchars($r['numero_operacion']??'')?></td><td><?=htmlspecialchars($r['estado'])?></td><td><?=htmlspecialchars($r['fecha_pago'])?></td></tr><?php endforeach;?></table>
