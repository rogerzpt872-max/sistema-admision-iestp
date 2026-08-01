<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/seguridad.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/conexion.php';

/**
 * Devuelve los parámetros de seguridad configurados en la base de datos.
 * Si la tabla no está disponible, usa valores seguros predeterminados.
 * El resultado se conserva durante la petición para evitar consultas repetidas.
 *
 * @return array{duracion_sesion:int,intentos_login:int,minutos_bloqueo:int,dias_cambio_clave:int,auditoria_activa:int}
 */
function configuracionSeguridad(): array
{
    static $configuracion = null;

    if (is_array($configuracion)) {
        return $configuracion;
    }

    $configuracion = [
        'duracion_sesion' => 30,
        'intentos_login' => 5,
        'minutos_bloqueo' => 15,
        'dias_cambio_clave' => 180,
        'auditoria_activa' => 1,
    ];

    try {
        $pdo = Conexion::obtener();
        $fila = $pdo->query(
            "SELECT duracion_sesion, intentos_login, minutos_bloqueo,
                    dias_cambio_clave, auditoria_activa
             FROM configuracion
             ORDER BY id_configuracion
             LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);

        if (is_array($fila)) {
            $configuracion['duracion_sesion'] = limitarEntero((int) ($fila['duracion_sesion'] ?? 30), 5, 1440, 30);
            $configuracion['intentos_login'] = limitarEntero((int) ($fila['intentos_login'] ?? 5), 1, 20, 5);
            $configuracion['minutos_bloqueo'] = limitarEntero((int) ($fila['minutos_bloqueo'] ?? 15), 1, 1440, 15);
            $configuracion['dias_cambio_clave'] = limitarEntero((int) ($fila['dias_cambio_clave'] ?? 180), 1, 3650, 180);
            $configuracion['auditoria_activa'] = (int) ($fila['auditoria_activa'] ?? 1) === 1 ? 1 : 0;
        }
    } catch (Throwable $error) {
        error_log('Configuración de seguridad: ' . $error->getMessage());
    }

    return $configuracion;
}

function limitarEntero(int $valor, int $minimo, int $maximo, int $predeterminado): int
{
    return ($valor >= $minimo && $valor <= $maximo) ? $valor : $predeterminado;
}

function segundosInactividadSesion(): int
{
    return configuracionSeguridad()['duracion_sesion'] * 60;
}
