<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_postulantes_excel.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__."/config/auth.php";
require_once __DIR__."/config/permisos.php";
require_once __DIR__."/config/conexion.php";

verificarSesion();
exigirPermiso("reportes.postulantes_excel");

$pdo=Conexion::obtener();

try{
$sql="SELECT
p.codigo_postulante,
p.dni,
p.apellido_paterno,
p.apellido_materno,
p.nombres,
p.fecha_nacimiento,
p.sexo,
p.correo,
p.celular,
c.codigo AS codigo_carrera,
c.nombre AS carrera,
p.estado_postulacion,
p.fecha_registro
FROM postulantes p
INNER JOIN carreras c ON c.id_carrera=p.id_carrera
WHERE p.estado=1
ORDER BY p.apellido_paterno,p.apellido_materno,p.nombres";
$rows=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}catch(PDOException $e){
error_log($e->getMessage());
exit("No fue posible generar el reporte.");
}

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=reporte_postulantes_".date("Ymd_His").".xls");
echo "\xEF\xBB\xBF";
?>
<table border="1">
<tr style="background:#07549a;color:#fff">
<th colspan="12">IESTP HUANCANÉ - REPORTE DE POSTULANTES</th>
</tr>
<tr>
<th>#</th><th>Código</th><th>DNI</th><th>Apellidos</th><th>Nombres</th><th>Nacimiento</th><th>Sexo</th><th>Celular</th><th>Carrera</th><th>Estado</th><th>Registro</th><th>Correo</th>
</tr>
<?php if(empty($rows)): ?>
<tr><td colspan="12">No existen registros.</td></tr>
<?php else: foreach($rows as $i=>$r): ?>
<tr>
<td><?= $i+1 ?></td>
<td><?= htmlspecialchars($r["codigo_postulante"]?: "SIN CÓDIGO") ?></td>
<td><?= htmlspecialchars($r["dni"]) ?></td>
<td><?= htmlspecialchars(trim($r["apellido_paterno"]." ".$r["apellido_materno"])) ?></td>
<td><?= htmlspecialchars($r["nombres"]) ?></td>
<td><?= htmlspecialchars($r["fecha_nacimiento"]) ?></td>
<td><?= htmlspecialchars($r["sexo"]) ?></td>
<td><?= htmlspecialchars($r["celular"]?: "Sin registrar") ?></td>
<td><?= htmlspecialchars($r["codigo_carrera"]." - ".$r["carrera"]) ?></td>
<td><?= htmlspecialchars($r["estado_postulacion"]) ?></td>
<td><?= htmlspecialchars($r["fecha_registro"]) ?></td>
<td><?= htmlspecialchars($r["correo"]) ?></td>
</tr>
<?php endforeach; endif; ?>
</table>