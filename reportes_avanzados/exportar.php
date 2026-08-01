<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_avanzados/exportar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1); require_once __DIR__.'/../config/auth.php';require_once __DIR__.'/../config/permisos.php';require_once __DIR__.'/../config/conexion.php';verificarSesion();exigirPermiso('reportes.ver');
$pdo=Conexion::obtener();$where=['p.estado=1'];$par=[];
$map=['carrera'=>'p.id_carrera','estado'=>'p.estado_postulacion','sexo'=>'p.sexo'];foreach($map as $k=>$col){if(($_GET[$k]??'')!==''){$where[]="$col=?";$par[]=$_GET[$k];}}
if(!empty($_GET['desde'])){$where[]='DATE(p.fecha_registro)>=?';$par[]=$_GET['desde'];}if(!empty($_GET['hasta'])){$where[]='DATE(p.fecha_registro)<=?';$par[]=$_GET['hasta'];}if(($_GET['edad_min']??'')!==''){$where[]='TIMESTAMPDIFF(YEAR,p.fecha_nacimiento,CURDATE())>=?';$par[]=(int)$_GET['edad_min'];}if(($_GET['edad_max']??'')!==''){$where[]='TIMESTAMPDIFF(YEAR,p.fecha_nacimiento,CURDATE())<=?';$par[]=(int)$_GET['edad_max'];}
$sql="SELECT p.codigo_postulante,p.dni,CONCAT(p.apellido_paterno,' ',p.apellido_materno,', ',p.nombres) nombre,TIMESTAMPDIFF(YEAR,p.fecha_nacimiento,CURDATE()) edad,p.sexo,c.nombre carrera,p.estado_postulacion,DATE(p.fecha_registro) fecha FROM postulantes p JOIN carreras c ON c.id_carrera=p.id_carrera WHERE ".implode(' AND ',$where).' ORDER BY p.fecha_registro DESC';$st=$pdo->prepare($sql);$st->execute($par);$rows=$st->fetchAll();$f=$_GET['formato']??'html';
if($f==='excel'){header('Content-Type: application/vnd.ms-excel; charset=UTF-8');header('Content-Disposition: attachment; filename="reporte_postulantes.xls"');echo "\xEF\xBB\xBF";}elseif($f==='word'){header('Content-Type: application/msword; charset=UTF-8');header('Content-Disposition: attachment; filename="reporte_postulantes.doc"');}else{header('Content-Type:text/html; charset=UTF-8');}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><title>Reporte avanzado</title><style>body{font-family:Arial,sans-serif}table{border-collapse:collapse;width:100%;font-size:12px}th,td{border:1px solid #777;padding:6px}th{background:#eee}h1{text-align:center}@media print{button{display:none}}</style></head><body><h1>Reporte avanzado de postulantes</h1><?php if($f==='html'):?><button onclick="window.print()">Imprimir / Guardar PDF</button><?php endif;?><p>Total: <?=count($rows)?> registros</p><table><thead><tr><th>Código</th><th>DNI</th><th>Postulante</th><th>Edad</th><th>Sexo</th><th>Carrera</th><th>Estado</th><th>Fecha</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><?php foreach($r as $v):?><td><?=htmlspecialchars((string)$v)?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></body></html>
