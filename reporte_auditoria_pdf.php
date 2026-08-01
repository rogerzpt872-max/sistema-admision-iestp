<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_auditoria_pdf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/permisos.php';
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auditoria.php';
require_once __DIR__ . '/reportes_lib/comun.php';
verificarSesion();
exigirPermiso('auditoria.ver');
$pdo = Conexion::obtener();
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['desde'] ?? '')) ? (string)$_GET['desde'] : date('Y-m-01');
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['hasta'] ?? '')) ? (string)$_GET['hasta'] : date('Y-m-d');
if ($desde > $hasta) { [$desde, $hasta] = [$hasta, $desde]; }
$stmt = $pdo->prepare("SELECT fecha, COALESCE(usuario,'SISTEMA') usuario, modulo, accion, COALESCE(direccion_ip,'') direccion_ip, COALESCE(detalle,'') detalle FROM auditoria WHERE fecha >= ? AND fecha < DATE_ADD(?, INTERVAL 1 DAY) ORDER BY fecha DESC LIMIT 5000");
$stmt->execute([$desde, $hasta]);
$filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
$pdf = rptCrearPdf($pdo, 'REPORTE DE AUDITORÍA', 'L');
$pdf->subtitulo = 'Periodo: ' . date('d/m/Y', strtotime($desde)) . ' al ' . date('d/m/Y', strtotime($hasta)) . ' | Registros: ' . count($filas);
$pdf->AddPage();
$pdf->encabezadoTabla(['Fecha','Usuario','Módulo','Acción','IP','Detalle'], [31,35,34,36,28,113]);
foreach ($filas as $f) {
    $pdf->fila([
        date('d/m/Y H:i', strtotime((string)$f['fecha'])),
        $f['usuario'], $f['modulo'], $f['accion'], $f['direccion_ip'], $f['detalle']
    ], [31,35,34,36,28,113]);
}
registrarAuditoria('GENERAR_REPORTE', 'REPORTES', "Reporte PDF de auditoría del {$desde} al {$hasta}");
$pdf->Output('I', "auditoria_{$desde}_{$hasta}.pdf");
