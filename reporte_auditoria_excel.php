<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_auditoria_excel.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/permisos.php';
require_once __DIR__ . '/config/conexion.php';
verificarSesion();
exigirPermiso('auditoria.ver');
$pdo = Conexion::obtener();
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['desde'] ?? '')) ? $_GET['desde'] : date('Y-m-01');
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['hasta'] ?? '')) ? $_GET['hasta'] : date('Y-m-d');
$stmt = $pdo->prepare("SELECT fecha, usuario, modulo, accion, detalle, direccion_ip, navegador FROM auditoria WHERE DATE(fecha) BETWEEN ? AND ? ORDER BY fecha DESC");
$stmt->execute([$desde, $hasta]);
$filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
$nombre = "auditoria_{$desde}_{$hasta}.csv";
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nombre . '"');
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'wb');
fputcsv($out, ['Fecha','Usuario','Módulo','Acción','Detalle','IP','Navegador'], ';');
foreach ($filas as $fila) { fputcsv($out, $fila, ';'); }
fclose($out);
