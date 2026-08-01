<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: auditoria/historial.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/permisos.php';
require_once __DIR__ . '/../config/conexion.php';
verificarSesion();
exigirPermiso('auditoria.ver');
$pdo=Conexion::obtener();
$filas=$pdo->query("SELECT id_auditoria,usuario,modulo,accion,detalle,direccion_ip,fecha FROM auditoria ORDER BY id_auditoria DESC LIMIT 1000")->fetchAll(PDO::FETCH_ASSOC);
require __DIR__ . '/../includes/header.php';
?>
<div class="card shadow"><div class="card-header bg-dark text-white"><h3 class="mb-0"><i class="fa-solid fa-clock-rotate-left"></i> Auditoría</h3></div><div class="card-body"><div class="table-responsive"><table id="tablaAuditoria" class="table table-bordered table-hover"><thead class="table-dark"><tr><th>#</th><th>Usuario</th><th>Módulo</th><th>Acción</th><th>Detalle</th><th>IP</th><th>Fecha</th></tr></thead><tbody><?php foreach($filas as $f): ?><tr><td><?= (int)$f['id_auditoria'] ?></td><td><?= htmlspecialchars($f['usuario']??'-') ?></td><td><?= htmlspecialchars($f['modulo']) ?></td><td><?= htmlspecialchars($f['accion']) ?></td><td><?= htmlspecialchars($f['detalle']??'-') ?></td><td><?= htmlspecialchars($f['direccion_ip']??'-') ?></td><td><?= htmlspecialchars($f['fecha']) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<script>document.addEventListener('DOMContentLoaded',()=>{if(window.jQuery&&jQuery.fn.DataTable){jQuery('#tablaAuditoria').DataTable({language:{url:'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json'},order:[[6,'desc']],pageLength:25});}});</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>