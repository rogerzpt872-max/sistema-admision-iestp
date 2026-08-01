<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: clientes/mi_constancia.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__ . "/../config/auth.php";
verificarSesion();
$id = (int)($_SESSION["id_postulante"] ?? 0);
if (!$id) {
    $_SESSION["error"] = "Su cuenta no tiene un postulante vinculado.";
    header("Location: " . URL_BASE . "index.php");
    exit();
}
header("Location: " . URL_BASE . "postulantes/constancia.php?id=" . $id);
exit();
