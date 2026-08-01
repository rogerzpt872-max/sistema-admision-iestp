<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_carreras_pdf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__.'/config/auth.php'; require_once __DIR__.'/config/permisos.php'; require_once __DIR__.'/config/conexion.php'; require_once __DIR__.'/reportes_lib/plantilla_html.php';
verificarSesion(); exigirPermiso('reportes.carreras_pdf'); $pdo=Conexion::obtener();
$sql="SELECT c.codigo,c.nombre,c.vacantes,COUNT(DISTINCT p.id_postulante) postulantes,COUNT(DISTINCT e.id_examen) evaluados,SUM(CASE WHEN p.estado_postulacion='ADMITIDO' THEN 1 ELSE 0 END) admitidos FROM carreras c LEFT JOIN postulantes p ON p.id_carrera=c.id_carrera AND p.estado=1 LEFT JOIN examenes e ON e.id_postulante=p.id_postulante WHERE c.estado=1 GROUP BY c.id_carrera,c.codigo,c.nombre,c.vacantes ORDER BY c.nombre";
$filas=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);$vac=0;$post=0;$eval=0;$adm=0;foreach($filas as $r){$vac+=(int)$r['vacantes'];$post+=(int)$r['postulantes'];$eval+=(int)$r['evaluados'];$adm+=(int)$r['admitidos'];}
reporteInicio($pdo,'REPORTE DE CARRERAS Y VACANTES','config');
?>
<div class="tabla-wrap"><table><colgroup><col style="width:5%"><col style="width:10%"><col style="width:35%"><col style="width:10%"><col style="width:11%"><col style="width:10%"><col style="width:10%"><col style="width:9%"></colgroup><thead><tr><th>N.º</th><th>CÓDIGO</th><th>PROGRAMA DE ESTUDIOS</th><th>VACANTES</th><th>POSTULANTES</th><th>EVALUADOS</th><th>ADMITIDOS</th><th>DISPONIBLES</th></tr></thead><tbody>
<?php if(!$filas):?><tr><td colspan="8" class="vacio">No existen carreras activas.</td></tr><?php endif;?>
<?php foreach($filas as $i=>$r):$disp=max(0,(int)$r['vacantes']-(int)$r['admitidos']);?><tr><td class="centrar"><?=$i+1?></td><td class="centrar negrita"><?=e($r['codigo'])?></td><td><?=e(mb_strtoupper($r['nombre'],'UTF-8'))?></td><td class="centrar negrita"><?=$r['vacantes']?></td><td class="centrar"><?=$r['postulantes']?></td><td class="centrar"><?=$r['evaluados']?></td><td class="centrar"><span class="badge ok"><?=$r['admitidos']?></span></td><td class="centrar"><span class="badge info"><?=$disp?></span></td></tr><?php endforeach;?></tbody></table></div>
<?php reporteFin(count($filas),'TOTAL DE CARRERAS');
