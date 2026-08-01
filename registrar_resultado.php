<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: registrar_resultado.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__ . "/config/config.php";
$query = '';
header("Location: " . URL_BASE . "resultados/registrar.php" . $query);
exit();
