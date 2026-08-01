<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reporte_usuarios_excel.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/permisos.php';
require_once __DIR__ . '/config/conexion.php';
verificarSesion();
soloAdministrador();
$pdo = Conexion::obtener();
$filas = $pdo->query("SELECT u.nombre_completo, u.usuario, u.correo, r.nombre AS rol, IF(u.estado=1,'ACTIVO','INACTIVO') AS estado, u.ultimo_acceso, u.fecha_registro FROM usuarios u INNER JOIN roles r ON r.id_rol=u.id_rol ORDER BY u.nombre_completo")->fetchAll(PDO::FETCH_ASSOC);
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="usuarios_' . date('Ymd_His') . '.csv"');
echo "\xEF\xBB\xBF";
$out=fopen('php://output','wb');
fputcsv($out,['Nombre completo','Usuario','Correo','Rol','Estado','Último acceso','Fecha de registro'],';');
foreach($filas as $fila){fputcsv($out,$fila,';');}
fclose($out);
