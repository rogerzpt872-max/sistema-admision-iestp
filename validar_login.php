<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: validar_login.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

/**
 * Compatibilidad con formularios antiguos que todavía envían el POST aquí.
 * Se delega al único controlador seguro de autenticación sin perder los datos.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

require __DIR__ . '/login.php';
