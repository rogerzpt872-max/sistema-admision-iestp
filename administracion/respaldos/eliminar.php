<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: administracion/respaldos/eliminar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/permisos.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../config/auditoria.php';
require_once __DIR__ . '/funciones.php';
exigirPermiso('respaldos.eliminar');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
try {
    validarCsrf();
    $nombre = nombreSeguroRespaldo((string)($_POST['archivo'] ?? ''));
    $archivo = directorioRespaldos() . '/' . $nombre;
    if (!is_file($archivo) || !unlink($archivo)) throw new RuntimeException('No se pudo eliminar el respaldo.');
    registrarAuditoria('ELIMINAR_RESPALDO', 'Respaldos', 'Se eliminó el respaldo ' . $nombre);
    $_SESSION['mensaje'] = 'Respaldo eliminado correctamente.';
} catch (Throwable $e) { $_SESSION['error'] = $e->getMessage(); }
header('Location: ' . URL_BASE . 'administracion/respaldos/index.php');
