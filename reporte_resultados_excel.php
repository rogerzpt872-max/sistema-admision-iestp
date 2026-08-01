<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_resultados_excel.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__.'/config/auth.php';
require_once __DIR__.'/config/permisos.php';
require_once __DIR__.'/config/conexion.php';
verificarSesion();
exigirPermiso('reportes.resultados_excel');
$pdo=Conexion::obtener();
try{
$sql="SELECT p.dni,p.apellido_paterno,p.apellido_materno,p.nombres,c.codigo,c.nombre AS carrera,e.puntaje,e.resultado,e.fecha_examen,e.observaciones
FROM examenes e
INNER JOIN postulantes p ON e.id_postulante=p.id_postulante
INNER JOIN carreras c ON p.id_carrera=c.id_carrera
ORDER BY e.fecha_examen DESC,e.puntaje DESC";
$resultados=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}catch(PDOException $e){error_log($e->getMessage());exit('No fue posible generar el reporte.');}
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=reporte_resultados_".date("Ymd_His").".xls");
header("Pragma: no-cache");
header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<table border="1">
<tr style="background:#07549a;color:#fff"><th colspan="9">SISTEMA DE ADMISIÓN IESTP HUANCANÉ</th></tr>
<tr><th colspan="9">Reporte de Resultados del Examen</th></tr>
<tr>
<th>#</th><th>DNI</th><th>Apellidos</th><th>Nombres</th><th>Carrera</th><th>Puntaje</th><th>Resultado</th><th>Fecha</th><th>Observaciones</th>
</tr>
<?php if(empty($resultados)): ?>
<tr><td colspan="9">No existen resultados registrados.</td></tr>
<?php else: foreach($resultados as $i=>$r): ?>
<tr>
<td><?= $i+1 ?></td>
<td><?= htmlspecialchars($r["dni"]) ?></td>
<td><?= htmlspecialchars(trim($r["apellido_paterno"]." ".$r["apellido_materno"])) ?></td>
<td><?= htmlspecialchars($r["nombres"]) ?></td>
<td><?= htmlspecialchars($r["codigo"]." - ".$r["carrera"]) ?></td>
<td><?= number_format((float)$r["puntaje"],2) ?></td>
<td><?= htmlspecialchars($r["resultado"]) ?></td>
<td><?= htmlspecialchars($r["fecha_examen"]) ?></td>
<td><?= htmlspecialchars($r["observaciones"]?: "Sin observaciones") ?></td>
</tr>
<?php endforeach; endif; ?>
</table>