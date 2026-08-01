<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: administracion/respaldos/monitor.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/permisos.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/funciones.php';
exigirPermiso('monitor.ver');
$pdo = Conexion::obtener();
$dbVersion = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
$dbName = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
$tables = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type='BASE TABLE'")->fetchColumn();
$ruta = directorioRespaldos();
$libre = @disk_free_space($ruta);
$total = @disk_total_space($ruta);
$porcentajeLibre = ($libre !== false && $total !== false && $total > 0) ? ($libre / $total) * 100 : null;
$estado = [
 ['PHP', PHP_VERSION, version_compare(PHP_VERSION, '8.1.0', '>=')],
 ['MySQL / MariaDB', $dbVersion, true],
 ['Base de datos', $dbName . ' (' . $tables . ' tablas)', $tables > 0],
 ['PDO MySQL', extension_loaded('pdo_mysql') ? 'Disponible' : 'No disponible', extension_loaded('pdo_mysql')],
 ['Carpeta de respaldos', is_writable($ruta) ? 'Escribible' : 'Sin permisos de escritura', is_writable($ruta)],
 ['Espacio libre', $libre !== false ? formatoBytes((int)$libre) . ($porcentajeLibre !== null ? ' (' . number_format($porcentajeLibre, 1) . '%)' : '') : 'No disponible', $porcentajeLibre === null || $porcentajeLibre >= 10],
 ['Límite de memoria PHP', (string)ini_get('memory_limit'), true],
 ['Zona horaria', date_default_timezone_get(), true],
];
$tituloPagina = 'Monitor del sistema';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container-xl"><div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 mb-1"><i class="fa-solid fa-heart-pulse me-2"></i>Monitor del sistema</h1><p class="text-muted mb-0">Diagnóstico básico del servidor y la base de datos.</p></div><a class="btn btn-outline-secondary" href="<?= URL_BASE ?>administracion/respaldos/index.php">Volver a respaldos</a></div>
<div class="row g-3"><?php foreach ($estado as [$nombre,$valor,$ok]): ?><div class="col-md-6 col-xl-4"><div class="card shadow-sm h-100"><div class="card-body"><div class="d-flex justify-content-between"><strong><?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></strong><i class="fa-solid <?= $ok ? 'fa-circle-check text-success' : 'fa-triangle-exclamation text-danger' ?>"></i></div><div class="mt-3 text-muted text-break"><?= htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8') ?></div></div></div></div><?php endforeach; ?></div>
<div class="alert <?= $porcentajeLibre !== null && $porcentajeLibre < 10 ? 'alert-danger' : 'alert-info' ?> mt-4 mb-0">Hora del servidor: <strong><?= date('d/m/Y H:i:s') ?></strong>. Este monitor no modifica la configuración del servidor.</div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
