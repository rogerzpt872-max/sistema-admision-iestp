<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/helpers.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


function limpiar($cadena)
{
    return htmlspecialchars(
        trim($cadena),
        ENT_QUOTES,
        "UTF-8"
    );
}

function redireccionar($ruta)
{
    header("Location: " . $ruta);
    exit();
}

function fechaPeru($fecha)
{
    return date(
        "d/m/Y",
        strtotime($fecha)
    );
}

function generarCodigoPostulante($id)
{
    return "POST-" .
           date("Y") .
           "-" .
           str_pad(
               $id,
               5,
               "0",
               STR_PAD_LEFT
           );
}

function estadoBadge($estado)
{
    switch ($estado) {

        case "ADMITIDO":
            return "<span class='badge bg-success'>ADMITIDO</span>";

        case "NO ADMITIDO":
            return "<span class='badge bg-danger'>NO ADMITIDO</span>";

        case "EVALUADO":
            return "<span class='badge bg-warning'>EVALUADO</span>";

        default:
            return "<span class='badge bg-secondary'>REGISTRADO</span>";
    }
}