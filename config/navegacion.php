<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/navegacion.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

/**
 * Redirige siempre a una ruta explícita del mismo módulo.
 * Evita usar index.php como destino porque index.php abre el Dashboard.
 */
function redirigirModulo(string $ruta, array $parametros = []): never
{
    $destino = URL_BASE . ltrim($ruta, "/");

    if ($parametros !== []) {
        $destino .= (str_contains($destino, "?") ? "&" : "?")
            . http_build_query($parametros);
    }

    header("Location: " . $destino);
    exit();
}
