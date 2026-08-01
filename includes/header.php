<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: includes/header.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/helpers.php";

verificarSesion();

/*
|--------------------------------------------------------------------------
| Encabezados básicos de seguridad
|--------------------------------------------------------------------------
*/

if (!headers_sent()) {
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header(
        "Permissions-Policy: camera=(self), microphone=(), geolocation=()"
    );
}

/*
|--------------------------------------------------------------------------
| Datos de la página
|--------------------------------------------------------------------------
*/

$tituloPagina = trim(
    (string) (
        $tituloPagina
        ?? NOMBRE_SISTEMA
    )
);

if ($tituloPagina === "") {
    $tituloPagina = NOMBRE_SISTEMA;
}

$rutaCssSistema =
    __DIR__
    . "/../assets/css/estilos.css";

$versionCssSistema =
    is_file($rutaCssSistema)
        ? (string) filemtime($rutaCssSistema)
        : "1";

$mensajeExito = isset($_SESSION["mensaje"])
    ? trim((string) $_SESSION["mensaje"])
    : "";

$mensajeError = isset($_SESSION["error"])
    ? trim((string) $_SESSION["error"])
    : "";

unset(
    $_SESSION["mensaje"],
    $_SESSION["error"]
);

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="color-scheme"
        content="light"
    >

    <meta
        name="theme-color"
        content="#0d6efd"
    >

    <title>
        <?= htmlspecialchars(
            $tituloPagina,
            ENT_QUOTES,
            "UTF-8"
        ) ?>
    </title>

    <!-- Bootstrap 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
        crossorigin="anonymous"
    >

    <!-- Font Awesome -->
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        rel="stylesheet"
        referrerpolicy="no-referrer"
    >

    <!-- DataTables -->
    <link
        href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css"
        rel="stylesheet"
    >

    <!-- CSS del sistema -->
    <link
        href="<?= URL_BASE ?>assets/css/estilos.css?v=<?= rawurlencode(
            $versionCssSistema
        ) ?>"
        rel="stylesheet"
    >

</head>

<body>

<a
    href="#contenidoPrincipal"
    class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-light shadow"
>
    Saltar al contenido principal
</a>

<?php require __DIR__ . "/menu.php"; ?>

<main
    id="contenidoPrincipal"
    class="container-fluid py-4"
    tabindex="-1"
>

<?php if ($mensajeExito !== ""): ?>

    <div
        class="alert alert-success alert-dismissible fade show"
        role="status"
        aria-live="polite"
    >

        <i
            class="fa-solid fa-circle-check"
            aria-hidden="true"
        ></i>

        <?= htmlspecialchars(
            $mensajeExito,
            ENT_QUOTES,
            "UTF-8"
        ) ?>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Cerrar mensaje"
        ></button>

    </div>

<?php endif; ?>

<?php if ($mensajeError !== ""): ?>

    <div
        class="alert alert-danger alert-dismissible fade show"
        role="alert"
        aria-live="assertive"
    >

        <i
            class="fa-solid fa-circle-exclamation"
            aria-hidden="true"
        ></i>

        <?= htmlspecialchars(
            $mensajeError,
            ENT_QUOTES,
            "UTF-8"
        ) ?>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Cerrar mensaje"
        ></button>

    </div>

<?php endif; ?>