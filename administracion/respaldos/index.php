<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: administracion/respaldos/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/permisos.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../config/auditoria.php';
require_once __DIR__ . '/funciones.php';

exigirPermiso('respaldos.ver');
$pdo = Conexion::obtener();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        validarCsrf();
        exigirPermiso('respaldos.crear');
        $tipo = trim((string)($_POST['tipo'] ?? 'completo'));
        $respaldo = crearRespaldoSql($pdo, $tipo);
        registrarAuditoria('CREAR_RESPALDO', 'Respaldos', 'Se creó el respaldo ' . $respaldo['nombre']);
        $_SESSION['mensaje'] = 'Respaldo creado correctamente: ' . $respaldo['nombre'];
    } catch (Throwable $e) {
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: ' . URL_BASE . 'administracion/respaldos/index.php');
    exit();
}

$respaldos = listarRespaldos();
$directorio = directorioRespaldos();
$tituloPagina = 'Copias de seguridad';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container-xl">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 class="h3 mb-1"><i class="fa-solid fa-database me-2"></i>Copias de seguridad</h1><p class="text-muted mb-0">Crea y administra respaldos SQL de la base de datos.</p></div>
    <a class="btn btn-outline-primary" href="<?= URL_BASE ?>administracion/respaldos/monitor.php"><i class="fa-solid fa-heart-pulse me-2"></i>Monitor del sistema</a>
  </div>

  <?php if (tienePermiso('respaldos.crear')): ?>
  <div class="card shadow-sm mb-4"><div class="card-body">
    <h2 class="h5">Crear nuevo respaldo</h2>
    <form method="post" class="row g-3 align-items-end">
      <?= csrfCampo() ?>
      <div class="col-md-6"><label class="form-label" for="tipo">Contenido</label><select class="form-select" id="tipo" name="tipo"><option value="completo">Estructura y datos</option><option value="estructura">Solo estructura</option><option value="datos">Solo datos</option></select></div>
      <div class="col-md-6"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Generar respaldo</button></div>
    </form>
    <small class="text-muted d-block mt-3">Los archivos se guardan fuera de las carpetas públicas de documentos del módulo y solo se descargan mediante una ruta protegida.</small>
  </div></div>
  <?php endif; ?>

  <div class="card shadow-sm"><div class="card-header bg-white"><strong>Historial de respaldos</strong></div><div class="card-body p-0"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Archivo</th><th>Fecha</th><th>Tamaño</th><th class="text-end">Acciones</th></tr></thead><tbody>
    <?php if ($respaldos === []): ?><tr><td colspan="4" class="text-center text-muted py-5">Todavía no existen respaldos.</td></tr><?php endif; ?>
    <?php foreach ($respaldos as $item): ?><tr><td><i class="fa-regular fa-file-code me-2"></i><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></td><td><?= date('d/m/Y H:i:s', $item['fecha']) ?></td><td><?= formatoBytes($item['tamano']) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-success" href="<?= URL_BASE ?>administracion/respaldos/descargar.php?archivo=<?= rawurlencode($item['nombre']) ?>"><i class="fa-solid fa-download"></i></a><?php if (tienePermiso('respaldos.eliminar')): ?><form method="post" action="<?= URL_BASE ?>administracion/respaldos/eliminar.php" class="d-inline" onsubmit="return confirm('¿Eliminar este respaldo?');"><?= csrfCampo() ?><input type="hidden" name="archivo" value="<?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div></div></div>
  <div class="alert alert-secondary mt-3 mb-0"><strong>Carpeta:</strong> <?= htmlspecialchars($directorio, ENT_QUOTES, 'UTF-8') ?></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
