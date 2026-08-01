<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/permisos.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/auth.php";

/*
|--------------------------------------------------------------------------
| Obtener el rol actual
|--------------------------------------------------------------------------
*/

function rolActual(): string
{
    return trim(
        (string) ($_SESSION["rol"] ?? "")
    );
}

/*
|--------------------------------------------------------------------------
| Alias heredado
|--------------------------------------------------------------------------
*/

function rol(): string
{
    return rolActual();
}

/*
|--------------------------------------------------------------------------
| Comprobación de roles
|--------------------------------------------------------------------------
*/

function esAdministrador(): bool
{
    return rolActual() === "Administrador";
}

function esSecretaria(): bool
{
    return rolActual() === "Secretaría";
}

function esCaja(): bool
{
    return rolActual() === "Caja";
}

function esDocente(): bool
{
    return rolActual() === "Docente";
}

function esDocenteAdmision(): bool
{
    return rolActual() === "Docente de Admisión";
}

function esDirector(): bool
{
    return rolActual() === "Director";
}

function esConsulta(): bool
{
    return rolActual() === "Consulta";
}

function esUsuario(): bool
{
    return rolActual() === "Usuario";
}

function esUsuarioInterno(): bool
{
    return in_array(
        rolActual(),
        [
            "Administrador",
            "Secretaría",
            "Caja",
            "Docente",
            "Docente de Admisión",
            "Director",
            "Consulta"
        ],
        true
    );
}

/*
|--------------------------------------------------------------------------
| Compatibilidad con módulos antiguos
|--------------------------------------------------------------------------
| El rol Cliente fue reemplazado por Usuario.
|--------------------------------------------------------------------------
*/

function esCliente(): bool
{
    return esUsuario();
}

/*
|--------------------------------------------------------------------------
| Redirección por acceso denegado
|--------------------------------------------------------------------------
*/

function accesoDenegado(): void
{
    header(
        "Location: "
        .
        URL_BASE
        .
        "acceso_denegado.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Protección por rol
|--------------------------------------------------------------------------
*/

function soloAdministrador(): void
{
    verificarSesion();

    if (!esAdministrador()) {
        accesoDenegado();
    }
}

function exigirAdministrador(): void
{
    soloAdministrador();
}

function administradorDocente(): void
{
    verificarSesion();

    if (!esUsuarioInterno()) {
        accesoDenegado();
    }
}

/*
|--------------------------------------------------------------------------
| Alias heredado
|--------------------------------------------------------------------------
| Antes permitía Administrador + Usuario.
| Ahora representa Administrador + Docente.
|--------------------------------------------------------------------------
*/

function administradorUsuario(): void
{
    administradorDocente();
}

function exigirUsuarioInterno(): void
{
    administradorDocente();
}

function soloDocente(): void
{
    verificarSesion();

    if (!esDocente()) {
        accesoDenegado();
    }
}

function exigirDocente(): void
{
    soloDocente();
}

function soloUsuario(): void
{
    verificarSesion();

    if (!esUsuario()) {
        accesoDenegado();
    }
}

function exigirUsuario(): void
{
    soloUsuario();
}

function cualquierUsuario(): void
{
    verificarSesion();
}

/*
|--------------------------------------------------------------------------
| Permisos cargados en sesión
|--------------------------------------------------------------------------
| Si login.php guarda una lista en $_SESSION["permisos"], esta función
| permite comprobarlos. El Administrador siempre tiene acceso total.
|--------------------------------------------------------------------------
*/

function tienePermiso(string $permiso): bool
{
    if (esAdministrador()) {
        return true;
    }

    $permisos = $_SESSION["permisos"] ?? [];

    if (!is_array($permisos)) {
        return false;
    }

    return in_array(
        $permiso,
        $permisos,
        true
    );
}

function exigirPermiso(string $permiso): void
{
    verificarSesion();

    if (!tienePermiso($permiso)) {
        accesoDenegado();
    }
}