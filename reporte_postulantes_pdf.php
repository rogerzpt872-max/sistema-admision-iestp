<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_postulantes_pdf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__.'/config/auth.php'; require_once __DIR__.'/config/permisos.php'; require_once __DIR__.'/config/conexion.php'; require_once __DIR__.'/reportes_lib/plantilla_html.php';
verificarSesion(); exigirPermiso('reportes.postulantes_pdf'); $pdo=Conexion::obtener();
$sql="SELECT p.codigo_postulante,p.dni,CONCAT(p.apellido_paterno,' ',p.apellido_materno,', ',p.nombres) nombres,c.codigo,c.nombre carrera,p.sexo,p.estado_postulacion,DATE(p.fecha_registro) fecha FROM postulantes p INNER JOIN carreras c ON c.id_carrera=p.id_carrera WHERE p.estado=1 ORDER BY p.apellido_paterno,p.apellido_materno,p.nombres";
$filas=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);$adm=0;$pend=0;$h=0;$m=0;foreach($filas as $r){if($r['estado_postulacion']==='ADMITIDO')$adm++;else $pend++;$sx=mb_strtoupper((string)$r['sexo'],'UTF-8');if(in_array($sx,['M','MASCULINO'],true))$h++;elseif(in_array($sx,['F','FEMENINO'],true))$m++;}
reporteInicio($pdo,'REPORTE GENERAL DE POSTULANTES','config');
?>
<div class="tabla-wrap"><table><colgroup><col style="width:4%"><col style="width:12%"><col style="width:9%"><col style="width:25%"><col style="width:28%"><col style="width:7%"><col style="width:9%"><col style="width:8%"></colgroup><thead><tr><th>N.º</th><th>CÓDIGO</th><th>DNI</th><th>APELLIDOS Y NOMBRES</th><th>PROGRAMA DE ESTUDIOS</th><th>SEXO</th><th>ESTADO</th><th>REGISTRO</th></tr></thead><tbody>
<?php if(!$filas):?><tr><td colspan="8" class="vacio">No existen postulantes registrados.</td></tr><?php endif;?>
<?php foreach($filas as $i=>$r):$ok=$r['estado_postulacion']==='ADMITIDO';?><tr><td class="centrar"><?=$i+1?></td><td class="centrar"><?=e($r['codigo_postulante']?:'-')?></td><td class="centrar"><?=e($r['dni'])?></td><td><?=e(mb_strtoupper($r['nombres'],'UTF-8'))?></td><td class="centrar"><?=e($r['codigo'].' - '.$r['carrera'])?></td><td class="centrar"><?=e($r['sexo']?:'-')?></td><td class="centrar"><span class="badge <?=$ok?'ok':'info'?>"><?=e($r['estado_postulacion'])?></span></td><td class="centrar"><?=date('d/m/Y',strtotime($r['fecha']))?></td></tr><?php endforeach;?></tbody></table></div>
<?php reporteFin(count($filas),'TOTAL DE POSTULANTES');
