<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: logout.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/auditoria.php';

if (sesionIniciada()) {
    registrarAuditoria(
        'LOGOUT',
        'AUTENTICACION',
        'Cierre de sesión del usuario ' . (string) ($_SESSION['usuario'] ?? '')
    );
}

cerrarSesion();
