<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/config.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

/**
 * Configuración general del sistema.
 * La URL se detecta automáticamente para funcionar en localhost, red local
 * y dominios HTTPS sin editar el código fuente.
 */

date_default_timezone_set('America/Lima');

define('NOMBRE_SISTEMA', 'Sistema de Gestión de Admisión');
define('INSTITUCION', 'IESTP Huancané');
define('VERSION', '10.5.5');
define('ANIO', date('Y'));

function detectarUrlBase(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    $esquema = $https ? 'https' : 'http';
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));

    if ($host === '' || preg_match('/[\r\n]/', $host)) {
        $host = 'localhost';
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/admision_iestp/index.php'));
    $marcador = '/admision_iestp/';
    $posicion = stripos($script, $marcador);

    if ($posicion !== false) {
        $ruta = substr($script, 0, $posicion + strlen($marcador));
    } else {
        $ruta = rtrim(dirname($script), '/.') . '/';
    }

    if ($ruta === '//' || $ruta === '') {
        $ruta = '/';
    }

    return $esquema . '://' . $host . $ruta;
}

// Para hosting o túneles se puede definir ADMISION_URL_PUBLICA como variable de entorno.
$urlPublica = trim((string) getenv('ADMISION_URL_PUBLICA'));
if ($urlPublica !== '' && filter_var($urlPublica, FILTER_VALIDATE_URL)) {
    $urlPublica = rtrim($urlPublica, '/') . '/';
} else {
    $urlPublica = detectarUrlBase();
}

define('URL_BASE', $urlPublica);
define('URL_PUBLICA_QR', $urlPublica);

define('CARPETA_FOTOS', 'fotos/');
define('CARPETA_QR', 'assets/qr/');
define('CARPETA_BARRAS', 'assets/barcode/');
define('PUNTAJE_MINIMO', 11);
define('MAX_INTENTOS', 5);
define('TIEMPO_BLOQUEO', 15); // minutos
define('TIEMPO_MAXIMO_INACTIVIDAD', 1800); // 30 minutos
