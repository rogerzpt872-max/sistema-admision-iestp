<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_pdf/constancia.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__ . "/../config/config.php";
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$url = URL_BASE . "postulantes/constancia.php";
if ($id) {
    $url .= "?id=" . $id;
}
header("Location: " . $url);
exit();
