<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/auth.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/seguridad.php";

if (!headers_sent()) {
    header("X-Frame-Options: SAMEORIGIN");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: strict-origin-when-cross-origin");
}

/*
|--------------------------------------------------------------------------
| Configuración segura de sesión
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {

    session_name("ADMISIONSESSID");

    $esHttps =
        (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || (isset($_SERVER["SERVER_PORT"]) && (int) $_SERVER["SERVER_PORT"] === 443);

    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "domain" => "",
        "secure" => $esHttps,
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}

/*
|--------------------------------------------------------------------------
| Tiempo máximo de inactividad
|--------------------------------------------------------------------------
|
| Se define con define() porque permite una comprobación previa segura.
| El valor está expresado en segundos: 1800 = 30 minutos.
|
*/

if (!defined("TIEMPO_MAXIMO_INACTIVIDAD")) {
    define("TIEMPO_MAXIMO_INACTIVIDAD", 1800);
}

/*
|--------------------------------------------------------------------------
| Destruir sesión completamente
|--------------------------------------------------------------------------
*/

function destruirSesion(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {

        $parametros = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            [
                "expires" => time() - 42000,
                "path" => $parametros["path"] ?? "/",
                "domain" => $parametros["domain"] ?? "",
                "secure" => (bool) ($parametros["secure"] ?? false),
                "httponly" => (bool) ($parametros["httponly"] ?? true),
                "samesite" => $parametros["samesite"] ?? "Lax"
            ]
        );
    }

    session_destroy();
}

/*
|--------------------------------------------------------------------------
| Verificar sesión iniciada
|--------------------------------------------------------------------------
*/

function verificarSesion(): void
{
    if (
        empty($_SESSION["id_usuario"])
        || empty($_SESSION["id_rol"])
        || empty($_SESSION["rol"])
    ) {

        destruirSesion();

        header("Location: " . URL_BASE . "login.php");
        exit();
    }

    $ultimoAcceso =
        isset($_SESSION["ultimo_acceso"])
            ? (int) $_SESSION["ultimo_acceso"]
            : 0;

    if (
        $ultimoAcceso > 0
        && (time() - $ultimoAcceso) > segundosInactividadSesion()
    ) {

        destruirSesion();

        header(
            "Location: "
            . URL_BASE
            . "login.php?expirada=1"
        );

        exit();
    }

    $huellaActual = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (!empty($_SESSION['huella_sesion']) && !hash_equals((string) $_SESSION['huella_sesion'], $huellaActual)) {
        destruirSesion();
        header('Location: ' . URL_BASE . 'login.php?sesion_invalida=1');
        exit();
    }

    $_SESSION['huella_sesion'] = $huellaActual;
    $_SESSION["ultimo_acceso"] = time();
}

/*
|--------------------------------------------------------------------------
| Saber si existe una sesión válida
|--------------------------------------------------------------------------
*/

function sesionIniciada(): bool
{
    return
        !empty($_SESSION["id_usuario"])
        && !empty($_SESSION["id_rol"])
        && !empty($_SESSION["rol"]);
}

/*
|--------------------------------------------------------------------------
| Cerrar sesión desde cualquier módulo
|--------------------------------------------------------------------------
*/

function cerrarSesion(): void
{
    destruirSesion();

    header("Location: " . URL_BASE . "login.php");
    exit();
}