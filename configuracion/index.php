<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: configuracion/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

$pdo = Conexion::obtener();

if (empty($_SESSION["csrf_configuracion"])) {
    $_SESSION["csrf_configuracion"] =
        bin2hex(random_bytes(32));
}

try {

    $configuracion = $pdo->query(
        "SELECT *
         FROM configuracion
         ORDER BY id_configuracion
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Configuración: "
        .
        $error->getMessage()
    );

    $configuracion = [];

    $_SESSION["error"] =
        "No fue posible cargar la configuración.";
}

$configuracion = $configuracion ?: [];

function valorConfiguracion(
    array $configuracion,
    string $campo,
    string $predeterminado = ""
): string {

    return htmlspecialchars(
        (string) (
            $configuracion[$campo]
            ??
            $predeterminado
        ),
        ENT_QUOTES,
        "UTF-8"
    );
}

function rutaConfiguracionPublica(
    mixed $ruta,
    string $predeterminada = ""
): string {

    $ruta = trim((string) $ruta);

    if ($ruta === "") {
        return $predeterminada;
    }

    $relativa = ltrim(
        str_replace("\\", "/", $ruta),
        "/"
    );

    if (
        str_contains($relativa, "../")
        || str_contains($relativa, "..\\")
    ) {
        return $predeterminada;
    }

    $raizProyecto = realpath(__DIR__ . "/../");

    $rutaFisica = realpath(
        __DIR__
        . "/../"
        . str_replace(
            "/",
            DIRECTORY_SEPARATOR,
            $relativa
        )
    );

    if (
        $raizProyecto === false
        || $rutaFisica === false
        || !str_starts_with(
            $rutaFisica,
            $raizProyecto . DIRECTORY_SEPARATOR
        )
        || !is_file($rutaFisica)
    ) {
        return $predeterminada;
    }

    return URL_BASE . $relativa;
}

$rutaLogo = rutaConfiguracionPublica(
    $configuracion["logo"] ?? "",
    URL_BASE . "assets/img/logo.png"
);

$rutaFondoLogin = rutaConfiguracionPublica(
    $configuracion["fondo_login"] ?? "",
    URL_BASE . "assets/img/fondo_login.jpg"
);

$rutaFirmaDirector = rutaConfiguracionPublica(
    $configuracion["firma_director"] ?? "",
    ""
);

$rutaFirmaPresidente = rutaConfiguracionPublica(
    $configuracion["firma_presidente"] ?? "",
    ""
);


/*
 * Este archivo solo consulta la estructura existente. Las tablas y columnas
 * deben instalarse desde los instaladores SQL/PHP del módulo, evitando cambios
 * de base de datos cada vez que se abre la pantalla de configuración.
 */
$carrerasCarrusel = [];

try {
    $tablaCarruselExiste = (bool) $pdo->query(
        "SELECT COUNT(*)
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'carrusel_login'"
    )->fetchColumn();

    if ($tablaCarruselExiste) {
        $columnasCarrusel = $pdo->query(
            "SHOW COLUMNS FROM carrusel_login"
        )->fetchAll(PDO::FETCH_COLUMN);

        $columnasCarrusel = array_flip($columnasCarrusel);

        $campoDuracion = isset($columnasCarrusel["duracion"])
            ? "cl.duracion"
            : "'3 años' AS duracion";
        $campoModalidad = isset($columnasCarrusel["modalidad"])
            ? "cl.modalidad"
            : "'Presencial' AS modalidad";
        $campoTurno = isset($columnasCarrusel["turno"])
            ? "cl.turno"
            : "'Diurno' AS turno";

        $sqlCarrusel =
            "SELECT
                c.id_carrera,
                c.codigo,
                c.nombre,
                cl.id_carrusel,
                cl.titulo,
                cl.descripcion,
                cl.imagen,
                cl.orden,
                cl.activo,
                {$campoDuracion},
                {$campoModalidad},
                {$campoTurno}
             FROM carreras c
             LEFT JOIN carrusel_login cl
                ON cl.id_carrera = c.id_carrera
             WHERE c.estado = 1
             ORDER BY COALESCE(cl.orden, 9999), c.codigo";
    } else {
        $sqlCarrusel =
            "SELECT
                c.id_carrera,
                c.codigo,
                c.nombre,
                NULL AS id_carrusel,
                NULL AS titulo,
                NULL AS descripcion,
                NULL AS imagen,
                1 AS orden,
                1 AS activo,
                '3 años' AS duracion,
                'Presencial' AS modalidad,
                'Diurno' AS turno
             FROM carreras c
             WHERE c.estado = 1
             ORDER BY c.codigo";

        $_SESSION["error"] =
            "El carrusel todavía no está instalado. Ejecute el instalador del módulo antes de guardar imágenes.";
    }

    $carrerasCarrusel = $pdo->query($sqlCarrusel)
        ->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $errorCarruselConfig) {
    error_log(
        "Configuración carrusel: " . $errorCarruselConfig->getMessage()
    );

    $_SESSION["error"] =
        "No fue posible cargar la configuración del carrusel.";
}

function versionArchivo(string $ruta): string
{
    return is_file($ruta) ? (string) filemtime($ruta) : "1";
}

require __DIR__ . "/../includes/header.php";

?>

<link
    rel="stylesheet"
    href="<?= URL_BASE ?>assets/css/configuracion.css?v=<?= versionArchivo(__DIR__ . '/../assets/css/configuracion.css') ?>"
>

<link
    rel="stylesheet"
    href="<?= URL_BASE ?>assets/css/configuracion-login-carrusel-extra.css?v=<?= versionArchivo(__DIR__ . '/../assets/css/configuracion-login-carrusel-extra.css') ?>"
>

<style>
/* Refuerzo responsive del módulo sin modificar las hojas globales. */
.settings-page,
.settings-layout,
.settings-form,
.settings-section {
    min-width: 0;
    max-width: 100%;
}

.settings-header h1,
.settings-header p,
.section-title h2,
.section-title p {
    overflow-wrap: anywhere;
}

@media (max-width: 768px) {
    .settings-page {
        padding: 16px 12px;
        overflow-x: hidden;
    }

    .settings-header {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 14px;
    }

    .settings-header h1 {
        font-size: clamp(1.65rem, 8vw, 2.15rem);
        line-height: 1.15;
        margin: 0;
    }

    .header-actions {
        display: grid;
        grid-template-columns: 1fr;
        width: 100%;
    }

    .header-actions .button {
        width: 100%;
        text-align: center;
    }

    .settings-layout {
        display: block;
    }

    .settings-menu {
        display: flex;
        gap: 8px;
        width: 100%;
        margin-bottom: 16px;
        padding: 10px;
        overflow-x: auto;
        overscroll-behavior-inline: contain;
        scroll-snap-type: inline mandatory;
    }

    .settings-menu .tab-button {
        flex: 0 0 auto;
        min-width: max-content;
        scroll-snap-align: start;
        white-space: nowrap;
    }

    .form-grid,
    .career-extra-grid {
        grid-template-columns: 1fr !important;
    }

    .field,
    .field.span-2 {
        grid-column: 1 / -1 !important;
        min-width: 0;
    }

    input, select, textarea {
        max-width: 100%;
    }

    .form-footer {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .form-footer .button {
        width: 100%;
    }
}
</style>

<section class="settings-page">

    <header class="settings-header">

        <div>

            <h1>
                Configuración del Sistema
            </h1>

            <p>
                Administre los datos institucionales, autoridades,
                proceso de admisión y documentos.
            </p>

        </div>

        <div class="header-actions">

            <a
                href="<?= URL_BASE ?>carrusel_login/index.php"
                class="button secondary"
            >
                Carrusel del Login
            </a>

            <a
                href="<?= URL_BASE ?>configuracion/index.php#configuracion"
                class="button secondary"
            >
                Configuración
            </a>

        </div>

    </header>

    <?php if (!empty($_SESSION["mensaje"])): ?>

        <div class="alert success">

            <?= htmlspecialchars($_SESSION["mensaje"]) ?>

        </div>

        <?php unset($_SESSION["mensaje"]); ?>

    <?php endif; ?>

    <?php if (!empty($_SESSION["error"])): ?>

        <div class="alert error">

            <?= htmlspecialchars($_SESSION["error"]) ?>

        </div>

        <?php unset($_SESSION["error"]); ?>

    <?php endif; ?>

    <div class="settings-layout">

        <aside class="settings-menu">

            <button
                type="button"
                class="tab-button active"
                data-tab="institucion"
            >
                Institución
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="autoridades"
            >
                Autoridades
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="admision"
            >
                Proceso de admisión
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="documentos"
            >
                Carnets y reportes
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="pagos"
            >
                Pagos
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="resultados"
            >
                Resultados y ranking
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="seguridad"
            >
                Seguridad
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="notificaciones"
            >
                Notificaciones
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="mantenimiento"
            >
                Mantenimiento
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="portada_login"
            >
                Login y Carrusel
            </button>

            <button
                type="button"
                class="tab-button"
                data-tab="apariencia"
            >
                Apariencia
            </button>

        </aside>

        <form
            action="<?= URL_BASE ?>configuracion/guardar.php"
            method="POST"
            enctype="multipart/form-data"
            class="settings-form"
            id="formConfiguracion"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_configuracion"]) ?>"
            >

            <section
                class="settings-section active"
                id="institucion"
            >

                <div class="section-title">

                    <h2>
                        Información institucional
                    </h2>

                    <p>
                        Datos utilizados en el sistema y documentos oficiales.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field span-2">

                        <label for="nombre_institucion">
                            Nombre de la institución *
                        </label>

                        <input
                            type="text"
                            name="nombre_institucion"
                            id="nombre_institucion"
                            maxlength="200"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "nombre_institucion",
                                defined("INSTITUCION")
                                    ? INSTITUCION
                                    : "IESTP Huancané"
                            ) ?>"
                            required
                        >

                    </div>

                    <div class="field span-2">

                        <label for="nombre_sistema">
                            Nombre del sistema *
                        </label>

                        <input
                            type="text"
                            name="nombre_sistema"
                            id="nombre_sistema"
                            maxlength="200"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "nombre_sistema",
                                defined("NOMBRE_SISTEMA")
                                    ? NOMBRE_SISTEMA
                                    : "Sistema de Admisión"
                            ) ?>"
                            required
                        >

                    </div>

                    <div class="field span-2">

                        <label for="lema_institucional">
                            Lema institucional
                        </label>

                        <input
                            type="text"
                            name="lema_institucional"
                            id="lema_institucional"
                            maxlength="255"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "lema_institucional",
                                "Formando Profesionales Técnicos Competentes"
                            ) ?>"
                        >

                    </div>

                    <div class="field span-2">

                        <label for="direccion">
                            Dirección
                        </label>

                        <input
                            type="text"
                            name="direccion"
                            id="direccion"
                            maxlength="255"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "direccion"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="telefono">
                            Teléfono
                        </label>

                        <input
                            type="text"
                            name="telefono"
                            id="telefono"
                            maxlength="30"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "telefono"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="correo">
                            Correo institucional
                        </label>

                        <input
                            type="email"
                            name="correo"
                            id="correo"
                            maxlength="150"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "correo"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label>
                            Enlaces y redes
                        </label>

                        <div class="field-information">
                            Configure la página web, redes sociales,
                            WhatsApp, ubicación y documentos en la sección
                            <strong>Enlaces institucionales</strong>.
                        </div>

                    </div>

                    <div class="field">

                        <label for="logo">
                            Logo institucional
                        </label>

                        <input
                            type="file"
                            name="logo"
                            id="logo"
                            accept=".jpg,.jpeg,.png,.webp"
                            data-preview="previewLogo"
                        >

                        <small>
                            JPG, PNG o WEBP. Máximo 2 MB.
                        </small>

                    </div>

                    <div class="preview-box span-2">

                        <img
                            src="<?= htmlspecialchars($rutaLogo) ?>"
                            id="previewLogo"
                            alt="Vista previa del logo"
                        >

                    </div>

                </div>

                <div class="section-title institutional-links-title">

                    <h2>
                        Enlaces institucionales
                    </h2>

                    <p>
                        Estos enlaces aparecerán automáticamente en el login
                        cuando tengan una dirección válida.
                    </p>

                </div>

                <div class="form-grid institutional-links-grid">

                    <div class="field">

                        <label for="pagina_web">
                            Página web oficial
                        </label>

                        <input
                            type="url"
                            name="pagina_web"
                            id="pagina_web_enlace"
                            maxlength="255"
                            placeholder="https://www.ejemplo.edu.pe"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "pagina_web"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="correo_admision">
                            Correo de admisión
                        </label>

                        <input
                            type="email"
                            name="correo_admision"
                            id="correo_admision"
                            maxlength="150"
                            placeholder="admision@instituto.edu.pe"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "correo_admision"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="facebook_url">
                            Facebook
                        </label>

                        <input
                            type="url"
                            name="facebook_url"
                            id="facebook_url"
                            maxlength="255"
                            placeholder="https://facebook.com/..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "facebook_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="instagram_url">
                            Instagram
                        </label>

                        <input
                            type="url"
                            name="instagram_url"
                            id="instagram_url"
                            maxlength="255"
                            placeholder="https://instagram.com/..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "instagram_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="youtube_url">
                            YouTube
                        </label>

                        <input
                            type="url"
                            name="youtube_url"
                            id="youtube_url"
                            maxlength="255"
                            placeholder="https://youtube.com/..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "youtube_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="tiktok_url">
                            TikTok
                        </label>

                        <input
                            type="url"
                            name="tiktok_url"
                            id="tiktok_url"
                            maxlength="255"
                            placeholder="https://tiktok.com/@..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "tiktok_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="whatsapp_url">
                            WhatsApp
                        </label>

                        <input
                            type="url"
                            name="whatsapp_url"
                            id="whatsapp_url"
                            maxlength="255"
                            placeholder="https://wa.me/51999999999"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "whatsapp_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="google_maps_url">
                            Google Maps
                        </label>

                        <input
                            type="url"
                            name="google_maps_url"
                            id="google_maps_url"
                            maxlength="500"
                            placeholder="https://maps.google.com/..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "google_maps_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="prospecto_url">
                            Descargar prospecto
                        </label>

                        <input
                            type="url"
                            name="prospecto_url"
                            id="prospecto_url"
                            maxlength="500"
                            placeholder="https://..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "prospecto_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="cronograma_url">
                            Cronograma de admisión
                        </label>

                        <input
                            type="url"
                            name="cronograma_url"
                            id="cronograma_url"
                            maxlength="500"
                            placeholder="https://..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "cronograma_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="resultados_url">
                            Consulta de resultados
                        </label>

                        <input
                            type="url"
                            name="resultados_url"
                            id="resultados_url"
                            maxlength="500"
                            placeholder="https://..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "resultados_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="mesa_partes_url">
                            Mesa de partes o formulario
                        </label>

                        <input
                            type="url"
                            name="mesa_partes_url"
                            id="mesa_partes_url"
                            maxlength="500"
                            placeholder="https://..."
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "mesa_partes_url"
                            ) ?>"
                        >

                    </div>

                    <div class="field span-2">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="mostrar_enlaces_login"
                                value="1"
                                <?= !isset(
                                    $configuracion["mostrar_enlaces_login"]
                                )
                                || !empty(
                                    $configuracion["mostrar_enlaces_login"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Mostrar enlaces institucionales en el login
                        </label>

                    </div>

                </div>

            </section>

            <section
                class="settings-section"
                id="autoridades"
            >

                <div class="section-title">

                    <h2>
                        Autoridades institucionales
                    </h2>

                    <p>
                        Estos datos aparecerán en constancias, actas y reportes.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field span-2">

                        <label for="nombre_director">
                            Director General
                        </label>

                        <input
                            type="text"
                            name="nombre_director"
                            id="nombre_director"
                            maxlength="150"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "nombre_director"
                            ) ?>"
                        >

                    </div>

                    <div class="field span-2">

                        <label for="presidente_admision">
                            Presidente de Admisión
                        </label>

                        <input
                            type="text"
                            name="presidente_admision"
                            id="presidente_admision"
                            maxlength="150"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "presidente_admision"
                            ) ?>"
                        >

                    </div>

                    <div class="field span-2">

                        <label for="secretario_academico">
                            Secretario Académico
                        </label>

                        <input
                            type="text"
                            name="secretario_academico"
                            id="secretario_academico"
                            maxlength="150"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "secretario_academico"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="firma_director">
                            Firma del Director
                        </label>

                        <input
                            type="file"
                            name="firma_director"
                            id="firma_director"
                            accept=".jpg,.jpeg,.png,.webp"
                            data-preview="previewFirmaDirector"
                        >

                    </div>

                    <div class="field">

                        <label for="firma_presidente">
                            Firma del Presidente
                        </label>

                        <input
                            type="file"
                            name="firma_presidente"
                            id="firma_presidente"
                            accept=".jpg,.jpeg,.png,.webp"
                            data-preview="previewFirmaPresidente"
                        >

                    </div>

                    <div class="preview-grid span-2">

                        <div class="preview-box">

                            <?php if ($rutaFirmaDirector !== ""): ?>

                                <img
                                    src="<?= htmlspecialchars($rutaFirmaDirector) ?>"
                                    id="previewFirmaDirector"
                                    alt="Firma del Director"
                                >

                            <?php else: ?>

                                <img
                                    src="<?= URL_BASE ?>assets/img/sin_foto.png"
                                    id="previewFirmaDirector"
                                    alt="Firma del Director"
                                >

                            <?php endif; ?>

                        </div>

                        <div class="preview-box">

                            <?php if ($rutaFirmaPresidente !== ""): ?>

                                <img
                                    src="<?= htmlspecialchars($rutaFirmaPresidente) ?>"
                                    id="previewFirmaPresidente"
                                    alt="Firma del Presidente"
                                >

                            <?php else: ?>

                                <img
                                    src="<?= URL_BASE ?>assets/img/sin_foto.png"
                                    id="previewFirmaPresidente"
                                    alt="Firma del Presidente"
                                >

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </section>

            <section
                class="settings-section"
                id="admision"
            >

                <div class="section-title">

                    <h2>
                        Proceso de admisión
                    </h2>

                    <p>
                        Parámetros generales del proceso vigente.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field">

                        <label for="periodo_admision">
                            Periodo de admisión
                        </label>

                        <input
                            type="text"
                            name="periodo_admision"
                            id="periodo_admision"
                            maxlength="20"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "periodo_admision",
                                date("Y")
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="puntaje_aprobatorio">
                            Puntaje aprobatorio *
                        </label>

                        <input
                            type="number"
                            name="puntaje_aprobatorio"
                            id="puntaje_aprobatorio"
                            min="0"
                            max="100"
                            step="0.01"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "puntaje_aprobatorio",
                                "55"
                            ) ?>"
                            required
                        >

                    </div>

                    <div class="field">

                        <label for="fecha_examen">
                            Fecha del examen
                        </label>

                        <input
                            type="date"
                            name="fecha_examen"
                            id="fecha_examen"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "fecha_examen"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="hora_examen">
                            Hora del examen
                        </label>

                        <input
                            type="time"
                            name="hora_examen"
                            id="hora_examen"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "hora_examen"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="estado_proceso">
                            Estado del proceso
                        </label>

                        <?php

                        $estadoProceso =
                            $configuracion["estado_proceso"]
                            ??
                            "ABIERTO";

                        ?>

                        <select
                            name="estado_proceso"
                            id="estado_proceso"
                        >

                            <option
                                value="ABIERTO"
                                <?= $estadoProceso === "ABIERTO"
                                    ? "selected"
                                    : "" ?>
                            >
                                Abierto
                            </option>

                            <option
                                value="CERRADO"
                                <?= $estadoProceso === "CERRADO"
                                    ? "selected"
                                    : "" ?>
                            >
                                Cerrado
                            </option>

                            <option
                                value="FINALIZADO"
                                <?= $estadoProceso === "FINALIZADO"
                                    ? "selected"
                                    : "" ?>
                            >
                                Finalizado
                            </option>

                        </select>

                    </div>

                    <div class="field">

                        <label for="vacantes_defecto">
                            Vacantes por defecto
                        </label>

                        <input
                            type="number"
                            name="vacantes_defecto"
                            id="vacantes_defecto"
                            min="1"
                            max="999"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "vacantes_defecto",
                                "30"
                            ) ?>"
                        >

                    </div>

                </div>

            </section>

            <section
                class="settings-section"
                id="documentos"
            >

                <div class="section-title">

                    <h2>
                        Carnets, constancias y reportes
                    </h2>

                    <p>
                        Textos utilizados en los documentos institucionales.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field span-2">

                        <label for="texto_reverso_carnet">
                            Texto del reverso del carnet
                        </label>

                        <textarea
                            name="texto_reverso_carnet"
                            id="texto_reverso_carnet"
                            rows="4"
                            maxlength="700"
                        ><?= valorConfiguracion(
                            $configuracion,
                            "texto_reverso_carnet",
                            "Documento personal e intransferible. Su uso está sujeto a las disposiciones del proceso de admisión."
                        ) ?></textarea>

                    </div>

                    <div class="field span-2">

                        <label for="pie_reportes">
                            Pie de página para reportes
                        </label>

                        <textarea
                            name="pie_reportes"
                            id="pie_reportes"
                            rows="3"
                            maxlength="500"
                        ><?= valorConfiguracion(
                            $configuracion,
                            "pie_reportes",
                            "Documento generado automáticamente por el Sistema de Gestión de Admisión."
                        ) ?></textarea>

                    </div>

                    <div class="field span-2">

                        <label for="texto_legal">
                            Texto legal o institucional
                        </label>

                        <textarea
                            name="texto_legal"
                            id="texto_legal"
                            rows="3"
                            maxlength="700"
                        ><?= valorConfiguracion(
                            $configuracion,
                            "texto_legal"
                        ) ?></textarea>

                    </div>

                </div>

            </section>


            <section
                class="settings-section"
                id="pagos"
            >

                <div class="section-title">

                    <h2>
                        Configuración de pagos
                    </h2>

                    <p>
                        Parámetros predeterminados para recibos y métodos de pago.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field">

                        <label for="monto_admision">
                            Monto por derecho de admisión
                        </label>

                        <input
                            type="number"
                            name="monto_admision"
                            id="monto_admision"
                            min="0"
                            step="0.01"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "monto_admision",
                                "50.00"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="moneda">
                            Moneda
                        </label>

                        <?php
                        $moneda =
                            $configuracion["moneda"]
                            ??
                            "PEN";
                        ?>

                        <select
                            name="moneda"
                            id="moneda"
                        >

                            <option
                                value="PEN"
                                <?= $moneda === "PEN"
                                    ? "selected"
                                    : "" ?>
                            >
                                Soles (PEN)
                            </option>

                            <option
                                value="USD"
                                <?= $moneda === "USD"
                                    ? "selected"
                                    : "" ?>
                            >
                                Dólares (USD)
                            </option>

                        </select>

                    </div>

                    <div class="field">

                        <label for="serie_recibo">
                            Serie de recibo
                        </label>

                        <input
                            type="text"
                            name="serie_recibo"
                            id="serie_recibo"
                            maxlength="20"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "serie_recibo",
                                "REC"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="responsable_caja">
                            Responsable de caja
                        </label>

                        <input
                            type="text"
                            name="responsable_caja"
                            id="responsable_caja"
                            maxlength="150"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "responsable_caja"
                            ) ?>"
                        >

                    </div>

                    <div class="field span-2">

                        <label>
                            Métodos de pago habilitados
                        </label>

                        <?php
                        $metodosPago =
                            explode(
                                ",",
                                $configuracion["metodos_pago"]
                                ??
                                "EFECTIVO,TRANSFERENCIA,DEPOSITO,YAPE,PLIN"
                            );
                        ?>

                        <div class="checkbox-grid">

                            <?php foreach (
                                [
                                    "EFECTIVO",
                                    "TRANSFERENCIA",
                                    "DEPOSITO",
                                    "YAPE",
                                    "PLIN"
                                ]
                                as $metodo
                            ): ?>

                                <label class="check-option">

                                    <input
                                        type="checkbox"
                                        name="metodos_pago[]"
                                        value="<?= $metodo ?>"
                                        <?= in_array(
                                            $metodo,
                                            $metodosPago,
                                            true
                                        )
                                            ? "checked"
                                            : "" ?>
                                    >

                                    <?= $metodo ?>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="permitir_pago_duplicado"
                                value="1"
                                <?= !empty(
                                    $configuracion["permitir_pago_duplicado"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Permitir pagos duplicados
                        </label>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="mostrar_firma_recibo"
                                value="1"
                                <?= !isset(
                                    $configuracion["mostrar_firma_recibo"]
                                )
                                || !empty(
                                    $configuracion["mostrar_firma_recibo"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Mostrar firma en recibos
                        </label>

                    </div>

                    <div class="field span-2">

                        <label for="texto_comprobante">
                            Texto del comprobante
                        </label>

                        <textarea
                            name="texto_comprobante"
                            id="texto_comprobante"
                            rows="3"
                            maxlength="500"
                        ><?= valorConfiguracion(
                            $configuracion,
                            "texto_comprobante",
                            "Pago correspondiente al derecho de admisión."
                        ) ?></textarea>

                    </div>

                </div>

            </section>

            <section
                class="settings-section"
                id="resultados"
            >

                <div class="section-title">

                    <h2>
                        Resultados y ranking
                    </h2>

                    <p>
                        Reglas para puntajes, ranking y publicaciones.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field">

                        <label for="puntaje_maximo">
                            Puntaje máximo
                        </label>

                        <input
                            type="number"
                            name="puntaje_maximo"
                            id="puntaje_maximo"
                            min="1"
                            max="100"
                            step="0.01"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "puntaje_maximo",
                                "100"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="criterio_desempate">
                            Criterio de desempate
                        </label>

                        <?php
                        $criterioDesempate =
                            $configuracion["criterio_desempate"]
                            ??
                            "APELLIDOS";
                        ?>

                        <select
                            name="criterio_desempate"
                            id="criterio_desempate"
                        >

                            <option
                                value="APELLIDOS"
                                <?= $criterioDesempate === "APELLIDOS"
                                    ? "selected"
                                    : "" ?>
                            >
                                Apellidos y nombres
                            </option>

                            <option
                                value="FECHA_REGISTRO"
                                <?= $criterioDesempate === "FECHA_REGISTRO"
                                    ? "selected"
                                    : "" ?>
                            >
                                Fecha de inscripción
                            </option>

                            <option
                                value="COMPARTIR_PUESTO"
                                <?= $criterioDesempate === "COMPARTIR_PUESTO"
                                    ? "selected"
                                    : "" ?>
                            >
                                Compartir el mismo puesto
                            </option>

                        </select>

                    </div>

                    <div class="field">

                        <label for="registros_pdf">
                            Registros por página PDF
                        </label>

                        <input
                            type="number"
                            name="registros_pdf"
                            id="registros_pdf"
                            min="10"
                            max="60"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "registros_pdf",
                                "40"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="orientacion_reportes">
                            Orientación de reportes
                        </label>

                        <?php
                        $orientacionReportes =
                            $configuracion["orientacion_reportes"]
                            ??
                            "VERTICAL";
                        ?>

                        <select
                            name="orientacion_reportes"
                            id="orientacion_reportes"
                        >

                            <option
                                value="VERTICAL"
                                <?= $orientacionReportes === "VERTICAL"
                                    ? "selected"
                                    : "" ?>
                            >
                                Vertical
                            </option>

                            <option
                                value="HORIZONTAL"
                                <?= $orientacionReportes === "HORIZONTAL"
                                    ? "selected"
                                    : "" ?>
                            >
                                Horizontal
                            </option>

                        </select>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="publicar_resultados"
                                value="1"
                                <?= !isset(
                                    $configuracion["publicar_resultados"]
                                )
                                || !empty(
                                    $configuracion["publicar_resultados"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Permitir consulta pública de resultados
                        </label>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="mostrar_ranking_general"
                                value="1"
                                <?= !isset(
                                    $configuracion["mostrar_ranking_general"]
                                )
                                || !empty(
                                    $configuracion["mostrar_ranking_general"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Mostrar ranking general
                        </label>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="ranking_por_carrera"
                                value="1"
                                <?= !isset(
                                    $configuracion["ranking_por_carrera"]
                                )
                                || !empty(
                                    $configuracion["ranking_por_carrera"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Habilitar ranking por carrera
                        </label>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="estado_automatico_examen"
                                value="1"
                                <?= !isset(
                                    $configuracion["estado_automatico_examen"]
                                )
                                || !empty(
                                    $configuracion["estado_automatico_examen"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Cambiar a EVALUADO al registrar nota
                        </label>

                    </div>

                </div>

            </section>

            <section
                class="settings-section"
                id="seguridad"
            >

                <div class="section-title">

                    <h2>
                        Seguridad y acceso
                    </h2>

                    <p>
                        Políticas generales de sesión e inicio de sesión.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field">

                        <label for="duracion_sesion">
                            Duración de sesión (minutos)
                        </label>

                        <input
                            type="number"
                            name="duracion_sesion"
                            id="duracion_sesion"
                            min="5"
                            max="1440"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "duracion_sesion",
                                "60"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="intentos_login">
                            Intentos máximos de acceso
                        </label>

                        <input
                            type="number"
                            name="intentos_login"
                            id="intentos_login"
                            min="1"
                            max="20"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "intentos_login",
                                "5"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="minutos_bloqueo">
                            Tiempo de bloqueo (minutos)
                        </label>

                        <input
                            type="number"
                            name="minutos_bloqueo"
                            id="minutos_bloqueo"
                            min="1"
                            max="1440"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "minutos_bloqueo",
                                "15"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="dias_cambio_clave">
                            Cambio de contraseña cada (días)
                        </label>

                        <input
                            type="number"
                            name="dias_cambio_clave"
                            id="dias_cambio_clave"
                            min="0"
                            max="365"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "dias_cambio_clave",
                                "90"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="auditoria_activa"
                                value="1"
                                <?= !isset(
                                    $configuracion["auditoria_activa"]
                                )
                                || !empty(
                                    $configuracion["auditoria_activa"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Activar auditoría
                        </label>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="mostrar_ultimo_acceso"
                                value="1"
                                <?= !isset(
                                    $configuracion["mostrar_ultimo_acceso"]
                                )
                                || !empty(
                                    $configuracion["mostrar_ultimo_acceso"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Mostrar último acceso
                        </label>

                    </div>

                </div>

            </section>

            <section
                class="settings-section"
                id="notificaciones"
            >

                <div class="section-title">

                    <h2>
                        Notificaciones
                    </h2>

                    <p>
                        Alertas mostradas al administrador en el sistema.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field span-2">

                        <label for="correo_notificaciones">
                            Correo para notificaciones
                        </label>

                        <input
                            type="email"
                            name="correo_notificaciones"
                            id="correo_notificaciones"
                            maxlength="150"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "correo_notificaciones"
                            ) ?>"
                        >

                    </div>

                    <?php
                    $alertas = [
                        "alerta_sin_pago" =>
                            "Avisar postulantes sin pago",
                        "alerta_sin_examen" =>
                            "Avisar postulantes sin examen",
                        "alerta_vacantes_completas" =>
                            "Avisar carreras con vacantes completas",
                        "alerta_proceso_cierre" =>
                            "Avisar próximo cierre del proceso"
                    ];
                    ?>

                    <?php foreach ($alertas as $campo => $texto): ?>

                        <div class="field">

                            <label class="check-option">

                                <input
                                    type="checkbox"
                                    name="<?= $campo ?>"
                                    value="1"
                                    <?= !isset(
                                        $configuracion[$campo]
                                    )
                                    || !empty(
                                        $configuracion[$campo]
                                    )
                                        ? "checked"
                                        : "" ?>
                                >

                                <?= $texto ?>

                            </label>

                        </div>

                    <?php endforeach; ?>

                    <?php if (!$carrerasCarrusel): ?>

                        <div class="carousel-empty-state">

                            No existen carreras activas.
                            Registre o active carreras para cargar sus imágenes.

                        </div>

                    <?php endif; ?>

                </div>

            </section>

            <section
                class="settings-section"
                id="mantenimiento"
            >

                <div class="section-title">

                    <h2>
                        Mantenimiento
                    </h2>

                    <p>
                        Opciones de mantenimiento general del sistema.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="modo_mantenimiento"
                                value="1"
                                <?= !empty(
                                    $configuracion["modo_mantenimiento"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Activar modo mantenimiento
                        </label>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="registro_postulantes_activo"
                                value="1"
                                <?= !isset(
                                    $configuracion["registro_postulantes_activo"]
                                )
                                || !empty(
                                    $configuracion["registro_postulantes_activo"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Permitir registro de postulantes
                        </label>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="impresion_carnet_activa"
                                value="1"
                                <?= !isset(
                                    $configuracion["impresion_carnet_activa"]
                                )
                                || !empty(
                                    $configuracion["impresion_carnet_activa"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Permitir impresión de carnets
                        </label>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="consulta_publica_activa"
                                value="1"
                                <?= !isset(
                                    $configuracion["consulta_publica_activa"]
                                )
                                || !empty(
                                    $configuracion["consulta_publica_activa"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Permitir consulta pública
                        </label>

                    </div>

                    <div class="field span-2">

                        <label for="mensaje_mantenimiento">
                            Mensaje de mantenimiento
                        </label>

                        <textarea
                            name="mensaje_mantenimiento"
                            id="mensaje_mantenimiento"
                            rows="3"
                            maxlength="500"
                        ><?= valorConfiguracion(
                            $configuracion,
                            "mensaje_mantenimiento",
                            "El sistema se encuentra temporalmente en mantenimiento."
                        ) ?></textarea>

                    </div>

                    <div class="field">

                        <label for="prefijo_postulante">
                            Prefijo del código de postulante
                        </label>

                        <input
                            type="text"
                            name="prefijo_postulante"
                            id="prefijo_postulante"
                            maxlength="30"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "prefijo_postulante",
                                "ADM"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="correlativo_inicial">
                            Correlativo inicial
                        </label>

                        <input
                            type="number"
                            name="correlativo_inicial"
                            id="correlativo_inicial"
                            min="1"
                            max="999999999"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "correlativo_inicial",
                                "1"
                            ) ?>"
                        >

                    </div>

                    <div class="field span-2 maintenance-actions">

                        <a
                            href="<?= URL_BASE ?>configuracion/exportar.php"
                            class="button secondary"
                        >
                            Exportar configuración
                        </a>

                        <a
                            href="<?= URL_BASE ?>configuracion/diagnostico.php"
                            class="button secondary"
                        >
                            Diagnóstico del sistema
                        </a>

                    </div>

                </div>

            </section>


            <section
                class="settings-section"
                id="portada_login"
            >

                <div class="section-title">

                    <h2>
                        Portada del Login
                    </h2>

                    <p>
                        Personalice el fondo y los textos de bienvenida.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field span-2">

                        <label for="texto_bienvenida">
                            Texto principal de bienvenida
                        </label>

                        <input
                            type="text"
                            name="texto_bienvenida"
                            id="texto_bienvenida"
                            maxlength="200"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "texto_bienvenida",
                                "Bienvenido al Sistema de Gestión de Admisión"
                            ) ?>"
                        >

                    </div>

                    <div class="field span-2">

                        <label for="subtexto_bienvenida">
                            Texto descriptivo
                        </label>

                        <textarea
                            name="subtexto_bienvenida"
                            id="subtexto_bienvenida"
                            rows="3"
                            maxlength="500"
                        ><?= valorConfiguracion(
                            $configuracion,
                            "subtexto_bienvenida",
                            "Administre postulantes, pagos, resultados, carnets y reportes desde una sola plataforma."
                        ) ?></textarea>

                    </div>

                    <div class="field span-2">

                        <label for="frase_login">
                            Frase institucional del login
                        </label>

                        <textarea
                            name="frase_login"
                            id="frase_login"
                            rows="2"
                            maxlength="400"
                        ><?= valorConfiguracion(
                            $configuracion,
                            "frase_login",
                            "La educación es el arma más poderosa que puedes usar para cambiar el mundo."
                        ) ?></textarea>

                    </div>

                    <div class="field span-2">

                        <label for="autor_frase_login">
                            Autor de la frase
                        </label>

                        <input
                            type="text"
                            name="autor_frase_login"
                            id="autor_frase_login"
                            maxlength="150"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "autor_frase_login",
                                "Nelson Mandela"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="intervalo_carrusel">
                            Cambio automático del carrusel
                        </label>

                        <select
                            name="intervalo_carrusel"
                            id="intervalo_carrusel"
                        >

                            <?php
                            $intervaloSeleccionado =
                                (int) (
                                    $configuracion["intervalo_carrusel"]
                                    ??
                                    5000
                                );
                            ?>

                            <?php foreach (
                                [
                                    3000 => "3 segundos",
                                    5000 => "5 segundos",
                                    7000 => "7 segundos",
                                    10000 => "10 segundos"
                                ]
                                as $valorIntervalo => $textoIntervalo
                            ): ?>

                                <option
                                    value="<?= $valorIntervalo ?>"
                                    <?= $intervaloSeleccionado === $valorIntervalo
                                        ? "selected"
                                        : "" ?>
                                >
                                    <?= $textoIntervalo ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="field">

                        <label class="check-option">

                            <input
                                type="checkbox"
                                name="mostrar_carrusel_login"
                                value="1"
                                <?= !isset(
                                    $configuracion["mostrar_carrusel_login"]
                                )
                                || !empty(
                                    $configuracion["mostrar_carrusel_login"]
                                )
                                    ? "checked"
                                    : "" ?>
                            >

                            Mostrar carrusel de carreras
                        </label>

                    </div>

                    <div class="field">

                        <label for="fondo_login">
                            Imagen de fondo del login
                        </label>

                        <input
                            type="file"
                            name="fondo_login"
                            id="fondo_login"
                            accept=".jpg,.jpeg,.png,.webp"
                            data-preview="previewFondoLogin"
                        >

                        <small>
                            Recomendado: 1920 × 1080 px. Máximo 2 MB.
                        </small>

                    </div>

                    <div class="field">

                        <label for="opacidad_fondo_login">
                            Oscurecimiento del fondo
                        </label>

                        <input
                            type="range"
                            name="opacidad_fondo_login"
                            id="opacidad_fondo_login"
                            min="0.20"
                            max="0.95"
                            step="0.05"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "opacidad_fondo_login",
                                "0.78"
                            ) ?>"
                        >

                        <small id="valorOpacidadLogin">
                            <?= valorConfiguracion(
                                $configuracion,
                                "opacidad_fondo_login",
                                "0.78"
                            ) ?>
                        </small>

                    </div>

                    <div class="preview-box span-2 login-background-preview">

                        <img
                            src="<?= htmlspecialchars($rutaFondoLogin) ?>"
                            id="previewFondoLogin"
                            alt="Vista previa del fondo del login"
                        >

                    </div>

                </div>


                <div class="section-title carousel-config-title">

                    <h2>
                        Imágenes de las carreras
                    </h2>

                    <p>
                        Suba una imagen por carrera. El nombre de la carrera
                        se mostrará automáticamente en el carrusel.
                    </p>

                </div>

                <div class="career-carousel-config">

                    <?php foreach ($carrerasCarrusel as $carrera): ?>

                        <article class="career-config-card">

                            <div class="career-config-image">

                                <?php if (!empty($carrera["imagen"])): ?>

                                    <img
                                        src="<?= URL_BASE ?><?= htmlspecialchars($carrera["imagen"]) ?>"
                                        id="preview_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                        alt="<?= htmlspecialchars($carrera["nombre"]) ?>"
                                    >

                                <?php else: ?>

                                    <img
                                        src="<?= URL_BASE ?>assets/img/sin_foto.png"
                                        id="preview_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                        alt="Sin imagen para <?= htmlspecialchars($carrera["nombre"]) ?>"
                                        class="career-placeholder"
                                    >

                                <?php endif; ?>

                                <div class="career-name-overlay">

                                    <span>
                                        <?= htmlspecialchars($carrera["codigo"]) ?>
                                    </span>

                                    <strong>
                                        <?= htmlspecialchars($carrera["nombre"]) ?>
                                    </strong>

                                </div>

                            </div>

                            <div class="career-config-form">

                                <input
                                    type="hidden"
                                    name="carrusel[<?= (int) $carrera["id_carrera"] ?>][id_carrera]"
                                    value="<?= (int) $carrera["id_carrera"] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="carrusel[<?= (int) $carrera["id_carrera"] ?>][id_carrusel]"
                                    value="<?= (int) ($carrera["id_carrusel"] ?? 0) ?>"
                                >

                                <div class="field">

                                    <label
                                        for="imagen_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                    >
                                        Imagen de la carrera
                                    </label>

                                    <input
                                        type="file"
                                        name="carrusel_imagen[<?= (int) $carrera["id_carrera"] ?>]"
                                        id="imagen_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        data-career-preview="preview_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                    >

                                    <small>
                                        JPG, PNG o WEBP. Máximo 3 MB.
                                    </small>

                                </div>

                                <div class="field">

                                    <label
                                        for="descripcion_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                    >
                                        Descripción
                                    </label>

                                    <textarea
                                        name="carrusel[<?= (int) $carrera["id_carrera"] ?>][descripcion]"
                                        id="descripcion_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                        rows="2"
                                        maxlength="500"
                                    ><?= htmlspecialchars($carrera["descripcion"] ?? "") ?></textarea>

                                </div>

                                <div class="career-extra-grid">

                                    <div class="field">

                                        <label>
                                            Duración
                                        </label>

                                        <input
                                            type="text"
                                            name="carrusel[<?= (int) $carrera["id_carrera"] ?>][duracion]"
                                            maxlength="50"
                                            value="<?= htmlspecialchars(
                                                $carrera["duracion"]
                                                ??
                                                "3 años"
                                            ) ?>"
                                        >

                                    </div>

                                    <div class="field">

                                        <label>
                                            Modalidad
                                        </label>

                                        <input
                                            type="text"
                                            name="carrusel[<?= (int) $carrera["id_carrera"] ?>][modalidad]"
                                            maxlength="50"
                                            value="<?= htmlspecialchars(
                                                $carrera["modalidad"]
                                                ??
                                                "Presencial"
                                            ) ?>"
                                        >

                                    </div>

                                    <div class="field">

                                        <label>
                                            Turno
                                        </label>

                                        <input
                                            type="text"
                                            name="carrusel[<?= (int) $carrera["id_carrera"] ?>][turno]"
                                            maxlength="50"
                                            value="<?= htmlspecialchars(
                                                $carrera["turno"]
                                                ??
                                                "Diurno"
                                            ) ?>"
                                        >

                                    </div>

                                </div>

                                <div class="field">

                                    <label
                                        for="orden_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                    >
                                        Orden
                                    </label>

                                    <input
                                        type="number"
                                        name="carrusel[<?= (int) $carrera["id_carrera"] ?>][orden]"
                                        id="orden_carrera_<?= (int) $carrera["id_carrera"] ?>"
                                        min="1"
                                        value="<?= (int) ($carrera["orden"] ?? 1) ?>"
                                    >

                                </div>

                                <label class="check-option">

                                    <input
                                        type="checkbox"
                                        name="carrusel[<?= (int) $carrera["id_carrera"] ?>][activo]"
                                        value="1"
                                        <?= !isset($carrera["activo"])
                                        || (int) $carrera["activo"] === 1
                                            ? "checked"
                                            : "" ?>
                                    >

                                    Mostrar en el login
                                </label>

                                <?php if (!empty($carrera["id_carrusel"])): ?>

                                    <label class="check-option delete-option">

                                        <input
                                            type="checkbox"
                                            name="carrusel[<?= (int) $carrera["id_carrera"] ?>][eliminar]"
                                            value="1"
                                        >

                                        Eliminar imagen actual
                                    </label>

                                <?php endif; ?>

                                <p class="career-save-note">
                                    Los cambios se aplicarán al pulsar
                                    <strong>Guardar configuración</strong>.
                                </p>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            </section>

            <section
                class="settings-section"
                id="apariencia"
            >

                <div class="section-title">

                    <h2>
                        Apariencia del sistema
                    </h2>

                    <p>
                        Colores institucionales utilizados en módulos y documentos.
                    </p>

                </div>

                <div class="form-grid">

                    <div class="field">

                        <label for="color_principal">
                            Color principal
                        </label>

                        <input
                            type="color"
                            name="color_principal"
                            id="color_principal"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "color_principal",
                                "#0b478d"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="color_secundario">
                            Color secundario
                        </label>

                        <input
                            type="color"
                            name="color_secundario"
                            id="color_secundario"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "color_secundario",
                                "#0d67e8"
                            ) ?>"
                        >

                    </div>

                    <div class="field">

                        <label for="color_menu">
                            Color del menú
                        </label>

                        <input
                            type="color"
                            name="color_menu"
                            id="color_menu"
                            value="<?= valorConfiguracion(
                                $configuracion,
                                "color_menu",
                                "#062f63"
                            ) ?>"
                        >

                    </div>

                    <div class="color-preview span-2">

                        <div
                            class="sample-primary"
                            id="samplePrimary"
                        >
                            Color principal
                        </div>

                        <div
                            class="sample-secondary"
                            id="sampleSecondary"
                        >
                            Color secundario
                        </div>

                        <div
                            class="sample-menu"
                            id="sampleMenu"
                        >
                            Color del menú
                        </div>

                    </div>

                </div>

            </section>

            <footer class="form-footer">

                <button
                    type="button"
                    class="button secondary"
                    id="btnRestablecer"
                >
                    Restablecer formulario
                </button>

                <button
                    type="submit"
                    class="button primary"
                    id="btnGuardarConfiguracion"
                >
                    Guardar configuración
                </button>

            </footer>

        </form>

    </div>

</section>

<script>

document.addEventListener("DOMContentLoaded", function () {

    const botonesPestana =
        document.querySelectorAll(".tab-button");

    const secciones =
        document.querySelectorAll(".settings-section");

    const formulario =
        document.getElementById("formConfiguracion");

    const botonGuardar =
        document.getElementById("btnGuardarConfiguracion");

    function activarPestana(id) {

        const seccion =
            document.getElementById(id);

        const boton =
            document.querySelector(
                `[data-tab="${CSS.escape(id)}"]`
            );

        if (!seccion || !boton) {
            return false;
        }

        botonesPestana.forEach(function (item) {
            item.classList.remove("active");
            item.setAttribute("aria-selected", "false");
        });

        secciones.forEach(function (item) {
            item.classList.remove("active");
            item.hidden = true;
        });

        boton.classList.add("active");
        boton.setAttribute("aria-selected", "true");

        seccion.classList.add("active");
        seccion.hidden = false;

        return true;
    }

    botonesPestana.forEach(function (boton) {

        boton.setAttribute("role", "tab");
        boton.setAttribute(
            "aria-selected",
            boton.classList.contains("active")
                ? "true"
                : "false"
        );

        boton.addEventListener(
            "click",
            function () {

                const objetivo =
                    boton.dataset.tab || "";

                if (!activarPestana(objetivo)) {
                    return;
                }

                history.replaceState(
                    null,
                    "",
                    "#" + encodeURIComponent(objetivo)
                );
            }
        );
    });

    secciones.forEach(function (seccion) {
        seccion.setAttribute("role", "tabpanel");

        if (!seccion.classList.contains("active")) {
            seccion.hidden = true;
        }
    });

    const pestañaInicial =
        decodeURIComponent(
            window.location.hash
                .replace("#", "")
        );

    if (pestañaInicial !== "") {
        activarPestana(pestañaInicial);
    }

    const tiposImagenPermitidos = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    function validarImagen(
        campo,
        limiteBytes,
        mensajeLimite
    ) {

        const archivo =
            campo.files
                ? campo.files[0]
                : null;

        if (!archivo) {
            return null;
        }

        if (
            !tiposImagenPermitidos.includes(
                archivo.type
            )
        ) {
            alert(
                "Solo se permiten imágenes JPG, PNG o WEBP."
            );

            campo.value = "";
            return null;
        }

        if (archivo.size > limiteBytes) {
            alert(mensajeLimite);
            campo.value = "";
            return null;
        }

        return archivo;
    }

    document
        .querySelectorAll(
            "input[type='file'][data-preview]"
        )
        .forEach(function (campo) {

            campo.addEventListener(
                "change",
                function () {

                    const archivo =
                        validarImagen(
                            this,
                            2 * 1024 * 1024,
                            "La imagen no debe superar los 2 MB."
                        );

                    if (!archivo) {
                        return;
                    }

                    const vista =
                        document.getElementById(
                            this.dataset.preview || ""
                        );

                    if (!vista) {
                        return;
                    }

                    const urlTemporal =
                        URL.createObjectURL(archivo);

                    vista.onload = function () {
                        URL.revokeObjectURL(
                            urlTemporal
                        );
                    };

                    vista.src = urlTemporal;
                }
            );
        });

    document
        .querySelectorAll(
            "input[type='file'][data-career-preview]"
        )
        .forEach(function (campo) {

            campo.addEventListener(
                "change",
                function () {

                    const archivo =
                        validarImagen(
                            this,
                            3 * 1024 * 1024,
                            "La imagen de la carrera no debe superar los 3 MB."
                        );

                    if (!archivo) {
                        return;
                    }

                    const vista =
                        document.getElementById(
                            this.dataset.careerPreview || ""
                        );

                    if (!vista) {
                        return;
                    }

                    const urlTemporal =
                        URL.createObjectURL(archivo);

                    vista.onload = function () {
                        URL.revokeObjectURL(
                            urlTemporal
                        );
                    };

                    vista.src = urlTemporal;
                }
            );
        });

    const colorPrincipal =
        document.getElementById("color_principal");

    const colorSecundario =
        document.getElementById("color_secundario");

    const colorMenu =
        document.getElementById("color_menu");

    function actualizarColores() {

        [
            ["samplePrimary", colorPrincipal],
            ["sampleSecondary", colorSecundario],
            ["sampleMenu", colorMenu]
        ].forEach(function (datos) {

            const muestra =
                document.getElementById(datos[0]);

            const campo = datos[1];

            if (
                muestra
                && campo
                && /^#[0-9A-Fa-f]{6}$/.test(
                    campo.value
                )
            ) {
                muestra.style.background =
                    campo.value;
            }
        });
    }

    [
        colorPrincipal,
        colorSecundario,
        colorMenu
    ].forEach(function (campo) {

        if (campo) {
            campo.addEventListener(
                "input",
                actualizarColores
            );
        }
    });

    actualizarColores();

    const opacidadLogin =
        document.getElementById(
            "opacidad_fondo_login"
        );

    const valorOpacidadLogin =
        document.getElementById(
            "valorOpacidadLogin"
        );

    if (
        opacidadLogin
        && valorOpacidadLogin
    ) {
        const actualizarOpacidad =
            function () {
                valorOpacidadLogin.textContent =
                    Number(this.value)
                        .toFixed(2);
            };

        opacidadLogin.addEventListener(
            "input",
            actualizarOpacidad
        );
    }

    const botonRestablecer =
        document.getElementById(
            "btnRestablecer"
        );

    if (
        botonRestablecer
        && formulario
    ) {
        botonRestablecer.addEventListener(
            "click",
            function () {

                const confirmado =
                    window.confirm(
                        "¿Desea descartar los cambios no guardados?"
                    );

                if (!confirmado) {
                    return;
                }

                formulario.reset();
                actualizarColores();

                if (
                    opacidadLogin
                    && valorOpacidadLogin
                ) {
                    valorOpacidadLogin.textContent =
                        Number(
                            opacidadLogin.value
                        ).toFixed(2);
                }
            }
        );
    }

    if (formulario) {
        formulario.addEventListener(
            "submit",
            function (evento) {

                const puntajeAprobatorio =
                    document.getElementById(
                        "puntaje_aprobatorio"
                    );

                const puntajeMaximo =
                    document.getElementById(
                        "puntaje_maximo"
                    );

                if (
                    puntajeAprobatorio
                    && puntajeMaximo
                    && Number(
                        puntajeAprobatorio.value
                    )
                    >
                    Number(puntajeMaximo.value)
                ) {
                    evento.preventDefault();

                    alert(
                        "El puntaje aprobatorio no puede ser mayor que el puntaje máximo."
                    );

                    activarPestana("resultados");
                    puntajeAprobatorio.focus();

                    return;
                }

                const urls =
                    formulario.querySelectorAll(
                        'input[type="url"]'
                    );

                for (const campo of urls) {

                    if (
                        campo.value.trim() !== ""
                        && !campo.checkValidity()
                    ) {
                        evento.preventDefault();

                        alert(
                            "Revise la dirección web ingresada en: "
                            + (
                                campo.labels
                                && campo.labels[0]
                                    ? campo.labels[0].textContent.trim()
                                    : campo.name
                            )
                        );

                        campo.focus();
                        return;
                    }
                }

                if (botonGuardar) {
                    botonGuardar.disabled = true;
                    botonGuardar.innerHTML =
                        "Guardando configuración...";
                }
            }
        );
    }
});

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>