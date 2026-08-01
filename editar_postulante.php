<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: editar_postulante.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__ . "/config/config.php";
$query = '';
if (isset($_GET['id'])) { $query = '?id=' . (int) $_GET['id']; }
header("Location: " . URL_BASE . "postulantes/editar.php" . $query);
exit();
