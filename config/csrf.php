<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/csrf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfCampo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function validarCsrf(): void
{
    $recibido = (string) ($_POST['csrf_token'] ?? '');
    $guardado = (string) ($_SESSION['csrf_token'] ?? '');
    if ($guardado === '' || $recibido === '' || !hash_equals($guardado, $recibido)) {
        throw new RuntimeException('La sesión del formulario venció. Actualice la página e inténtelo nuevamente.');
    }
}
