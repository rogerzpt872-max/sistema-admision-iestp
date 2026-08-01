<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_carreras_excel.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__.'/config/auth.php';
require_once __DIR__.'/config/permisos.php';
require_once __DIR__.'/config/conexion.php';
verificarSesion();
exigirPermiso('reportes.carreras_excel');
$pdo=Conexion::obtener();
try{
$rows=$pdo->query("SELECT c.codigo,c.nombre,c.vacantes,c.estado,COUNT(p.id_postulante) total FROM carreras c LEFT JOIN postulantes p ON p.id_carrera=c.id_carrera AND p.estado=1 GROUP BY c.id_carrera,c.codigo,c.nombre,c.vacantes,c.estado ORDER BY c.nombre")->fetchAll(PDO::FETCH_ASSOC);
}catch(PDOException $e){error_log($e->getMessage());exit('No fue posible generar el reporte.');}
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename=reporte_carreras_'.date('Ymd_His').'.xls');
echo "\xEF\xBB\xBF";
?>
<table border="1">
<tr style="background:#07549a;color:white"><th colspan="5">SISTEMA DE ADMISIÓN IESTP HUANCANÉ</th></tr>
<tr><th>Código</th><th>Carrera</th><th>Vacantes</th><th>Estado</th><th>Postulantes</th></tr>
<?php if(empty($rows)): ?>
<tr><td colspan="5">No existen carreras registradas.</td></tr>
<?php else: foreach($rows as $r): ?>
<tr>
<td><?= htmlspecialchars($r['codigo']) ?></td>
<td><?= htmlspecialchars($r['nombre']) ?></td>
<td><?= htmlspecialchars($r['vacantes']) ?></td>
<td><?= $r['estado']?'Activo':'Inactivo' ?></td>
<td><?= htmlspecialchars($r['total']) ?></td>
</tr>
<?php endforeach; endif; ?>
</table>