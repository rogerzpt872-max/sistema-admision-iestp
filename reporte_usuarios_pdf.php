<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_usuarios_pdf.php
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
soloAdministrador();
$pdo = Conexion::obtener();
$filas = $pdo->query("SELECT u.nombre_completo,u.usuario,COALESCE(u.correo,'') correo,r.nombre rol,IF(u.estado=1,'ACTIVO','INACTIVO') estado,COALESCE(DATE_FORMAT(u.ultimo_acceso,'%d/%m/%Y %H:%i'),'NUNCA') ultimo_acceso,DATE_FORMAT(u.fecha_registro,'%d/%m/%Y') fecha_registro FROM usuarios u INNER JOIN roles r ON r.id_rol=u.id_rol ORDER BY r.nombre,u.nombre_completo")->fetchAll(PDO::FETCH_ASSOC);
$pdf = rptCrearPdf($pdo, 'REPORTE DE USUARIOS Y ROLES', 'L');
$pdf->subtitulo = 'Usuarios registrados: ' . count($filas);
$pdf->AddPage();
$pdf->encabezadoTabla(['Nombre completo','Usuario','Correo','Rol','Estado','Último acceso','Registro'], [55,28,55,35,24,43,27]);
foreach ($filas as $f) {
    $pdf->fila([$f['nombre_completo'],$f['usuario'],$f['correo'],$f['rol'],$f['estado'],$f['ultimo_acceso'],$f['fecha_registro']], [55,28,55,35,24,43,27]);
}
registrarAuditoria('GENERAR_REPORTE', 'REPORTES', 'Reporte PDF de usuarios y roles');
$pdf->Output('I', 'usuarios_roles_' . date('Ymd_His') . '.pdf');
