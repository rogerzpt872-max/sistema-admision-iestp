<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: prueba_fpdf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


error_reporting(E_ALL);
ini_set("display_errors", "1");

$ruta = __DIR__ . "/fpdf/fpdf.php";

echo "Ruta buscada: " . $ruta . "<br>";

echo file_exists($ruta)
    ? "El archivo existe.<br>"
    : "El archivo NO existe.<br>";

require_once $ruta;

echo class_exists("FPDF")
    ? "FPDF cargado correctamente."
    : "La clase FPDF no se cargó.";