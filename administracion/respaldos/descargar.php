<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: administracion/respaldos/descargar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/permisos.php';
require_once __DIR__ . '/../../config/auditoria.php';
require_once __DIR__ . '/funciones.php';
exigirPermiso('respaldos.ver');
try {
    $nombre = nombreSeguroRespaldo((string)($_GET['archivo'] ?? ''));
    $archivo = directorioRespaldos() . '/' . $nombre;
    if (!is_file($archivo) || !is_readable($archivo)) throw new RuntimeException('El respaldo solicitado no existe.');
    registrarAuditoria('DESCARGAR_RESPALDO', 'Respaldos', 'Se descargó el respaldo ' . $nombre);
    header('Content-Type: application/sql; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . filesize($archivo));
    header('X-Content-Type-Options: nosniff');
    readfile($archivo);
} catch (Throwable $e) {
    http_response_code(404);
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
