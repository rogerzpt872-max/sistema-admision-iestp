<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: consultas/verificar_qr.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

$codigo = trim((string) ($_GET['codigo'] ?? ''));
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$parametros = [];
if ($codigo !== '') {
    $parametros['codigo'] = $codigo;
} elseif ($id && $id > 0) {
    $parametros['id'] = $id;
}

header('Location: ' . URL_BASE . 'verificar.php' . ($parametros ? '?' . http_build_query($parametros) : ''));
exit;
