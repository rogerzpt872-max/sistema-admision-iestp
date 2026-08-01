<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: login.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/config/auditoria.php";
require_once __DIR__ . "/config/seguridad.php";

$seguridadLogin = configuracionSeguridad();
$maxIntentosLogin = $seguridadLogin["intentos_login"];
$tiempoBloqueoLogin = $seguridadLogin["minutos_bloqueo"];

if (empty($_SESSION["csrf_login"])) {
    $_SESSION["csrf_login"] = bin2hex(random_bytes(32));
}

if (isset($_SESSION["id_usuario"])) {
    header("Location: " . URL_BASE . "index.php");
    exit();
}

$pdo = Conexion::obtener();

$error = "";
$usuarioIngresado = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $usuarioIngresado = strtolower(trim((string) ($_POST["usuario"] ?? "")));
    $usuarioIngresado = mb_substr($usuarioIngresado, 0, 50, "UTF-8");
    $password = (string) ($_POST["password"] ?? "");
    $csrfRecibido = (string) ($_POST["csrf_token"] ?? "");

    if (
        $csrfRecibido === ""
        || !hash_equals($_SESSION["csrf_login"], $csrfRecibido)
    ) {

        $error = "La sesión del formulario venció. Recargue la página e intente nuevamente.";

    } elseif ($usuarioIngresado === "") {

        $error = "Ingrese su usuario.";

    } elseif (
        !preg_match('/^[a-z0-9._-]{3,50}$/', $usuarioIngresado)
    ) {

        $error = "El nombre de usuario no tiene un formato válido.";

    } elseif ($password === "") {

        $error = "Ingrese su contraseña.";

    } elseif (strlen($password) > 255) {

        $error = "La contraseña es demasiado larga.";

    } else {

        $sql = "
            SELECT
                u.id_usuario,
                u.id_postulante,
                u.nombre_completo,
                u.usuario,
                u.password,
                u.estado,
                u.intentos_fallidos,
                u.bloqueado_hasta,
                r.id_rol,
                r.nombre AS rol
            FROM usuarios u
            INNER JOIN roles r
                ON u.id_rol = r.id_rol
            WHERE LOWER(u.usuario) = LOWER(?)
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuarioIngresado]);

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {

            registrarAuditoria('LOGIN_FALLIDO', 'AUTENTICACION', 'Intento con usuario inexistente: ' . $usuarioIngresado);
            $error = "Usuario o contraseña incorrectos.";

        } elseif ((int) $usuario["estado"] !== 1) {

            registrarAuditoria('LOGIN_BLOQUEADO', 'AUTENTICACION', 'Intento de acceso a cuenta deshabilitada: ' . $usuarioIngresado);
            $error = "La cuenta se encuentra deshabilitada.";

        } else {

            $ahora = new DateTime();

            if (!empty($usuario["bloqueado_hasta"])) {

                $bloqueadoHasta = new DateTime(
                    $usuario["bloqueado_hasta"]
                );

                if ($bloqueadoHasta > $ahora) {

                    $error =
                        "La cuenta está bloqueada temporalmente. " .
                        "Intente nuevamente después de las " .
                        $bloqueadoHasta->format("H:i") . ".";

                } else {

                    $sql = "
                        UPDATE usuarios
                        SET
                            intentos_fallidos = 0,
                            bloqueado_hasta = NULL
                        WHERE id_usuario = ?
                    ";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $usuario["id_usuario"]
                    ]);

                    $usuario["intentos_fallidos"] = 0;
                    $usuario["bloqueado_hasta"] = null;
                }
            }

            if ($error === "") {

                if (
                    !password_verify(
                        $password,
                        $usuario["password"]
                    )
                ) {

                    $intentos =
                        (int) $usuario["intentos_fallidos"] + 1;

                    if ($intentos >= $maxIntentosLogin) {

                        $bloqueo = new DateTime();

                        $bloqueo->modify(
                            "+" . $tiempoBloqueoLogin . " minutes"
                        );

                        $sql = "
                            UPDATE usuarios
                            SET
                                intentos_fallidos = ?,
                                bloqueado_hasta = ?
                            WHERE id_usuario = ?
                        ";

                        $stmt = $pdo->prepare($sql);

                        $stmt->execute([
                            $intentos,
                            $bloqueo->format("Y-m-d H:i:s"),
                            $usuario["id_usuario"]
                        ]);

                        $error =
                            "Se superó el número máximo de intentos. " .
                            "La cuenta fue bloqueada durante " .
                            $tiempoBloqueoLogin .
                            " minutos.";

                    } else {

                        $sql = "
                            UPDATE usuarios
                            SET intentos_fallidos = ?
                            WHERE id_usuario = ?
                        ";

                        $stmt = $pdo->prepare($sql);

                        $stmt->execute([
                            $intentos,
                            $usuario["id_usuario"]
                        ]);

                        $restantes =
                            $maxIntentosLogin - $intentos;

                        $error =
                            "Usuario o contraseña incorrectos. " .
                            "Intentos restantes: " .
                            $restantes . ".";
                    }

                } else {

                    session_regenerate_id(true);

                    $_SESSION["id_usuario"] =
                        $usuario["id_usuario"];

                    $_SESSION["id_rol"] =
                        $usuario["id_rol"];

                    $_SESSION["id_postulante"] =
                        $usuario["id_postulante"];

                    $_SESSION["nombre"] =
                        $usuario["nombre_completo"];

                    $_SESSION["usuario"] =
                        $usuario["usuario"];

                    $_SESSION["rol"] =
                        $usuario["rol"];

                    $_SESSION['huella_sesion'] = hash(
                        'sha256',
                        (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')
                    );

                    $_SESSION["ultimo_acceso"] =
                        time();

                    $stmtPermisos = $pdo->prepare(
                        "SELECT p.codigo
                         FROM permisos p
                         INNER JOIN rol_permisos rp
                             ON rp.id_permiso = p.id_permiso
                         WHERE rp.id_rol = ?
                         ORDER BY p.codigo"
                    );

                    $stmtPermisos->execute([
                        $usuario["id_rol"]
                    ]);

                    $_SESSION["permisos"] =
                        $stmtPermisos->fetchAll(
                            PDO::FETCH_COLUMN
                        );

                    $sql = "
                        UPDATE usuarios
                        SET
                            intentos_fallidos = 0,
                            bloqueado_hasta = NULL,
                            ultimo_acceso = NOW()
                        WHERE id_usuario = ?
                    ";

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        $usuario["id_usuario"]
                    ]);

                    registrarAuditoria(
                        'LOGIN_EXITOSO',
                        'AUTENTICACION',
                        'Inicio de sesión correcto para el usuario ' . $usuario["usuario"]
                    );

                    $_SESSION["csrf_login"] = bin2hex(random_bytes(32));

                    header(
                        "Location: " .
                        URL_BASE .
                        "index.php"
                    );

                    exit();
                }
            }
        }
    }
}



try {

    $configuracionLogin = $pdo->query(
        "SELECT
            nombre_institucion,
            nombre_sistema,
            lema_institucional,
            direccion,
            telefono,
            correo,
            pagina_web,
            logo,
            fondo_login,
            periodo_admision,
            estado_proceso,
            texto_bienvenida,
            frase_login,
            autor_frase_login,
            color_principal,
            color_secundario,
            opacidad_fondo_login,
            intervalo_carrusel,
            mostrar_carrusel_login,
            mostrar_enlaces_login,
            facebook_url,
            instagram_url,
            youtube_url,
            whatsapp_url,
            google_maps_url,
            prospecto_url,
            cronograma_url,
            resultados_url,
            correo_admision
         FROM configuracion
         ORDER BY id_configuracion
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC) ?: [];

} catch (PDOException $errorConfiguracionLogin) {

    error_log(
        "Login - configuración: "
        .
        $errorConfiguracionLogin->getMessage()
    );

    $configuracionLogin = [];
}

function loginEscapar(mixed $valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function loginVersionArchivo(string $ruta): string
{
    return is_file($ruta) ? (string) filemtime($ruta) : "1";
}

function loginUrlExterna(mixed $valor): string
{
    $url = trim((string) $valor);

    if ($url === "" || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return "";
    }

    $esquema = strtolower((string) parse_url($url, PHP_URL_SCHEME));

    return in_array($esquema, ["http", "https"], true) ? $url : "";
}

function loginRutaPublica(
    string $ruta,
    string $predeterminada
): string {

    $ruta = trim($ruta);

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

    $raizProyecto = realpath(__DIR__);

    $fisica = realpath(
        __DIR__
        . DIRECTORY_SEPARATOR
        . str_replace(
            "/",
            DIRECTORY_SEPARATOR,
            $relativa
        )
    );

    if (
        $raizProyecto === false
        || $fisica === false
        || !str_starts_with(
            $fisica,
            $raizProyecto . DIRECTORY_SEPARATOR
        )
        || !is_file($fisica)
    ) {
        return $predeterminada;
    }

    return URL_BASE . $relativa;
}

$nombreInstitucion =
    $configuracionLogin["nombre_institucion"]
    ??
    (defined("INSTITUCION")
        ? INSTITUCION
        : "IESTP Huancané");

$nombreSistema =
    $configuracionLogin["nombre_sistema"]
    ??
    (defined("NOMBRE_SISTEMA")
        ? NOMBRE_SISTEMA
        : "Sistema de Gestión de Admisión");

$periodoAdmision =
    $configuracionLogin["periodo_admision"]
    ??
    date("Y");

$lemaInstitucional =
    $configuracionLogin["lema_institucional"]
    ??
    "Formando profesionales para el futuro";

$estadoProceso =
    strtoupper(
        (string) (
            $configuracionLogin["estado_proceso"]
            ??
            "ABIERTO"
        )
    );

$textoBienvenida =
    $configuracionLogin["texto_bienvenida"]
    ??
    "Ingrese sus credenciales para acceder al sistema";

$fraseLogin =
    $configuracionLogin["frase_login"]
    ??
    "La educación es el arma más poderosa que puedes usar para cambiar el mundo.";

$autorFrase =
    $configuracionLogin["autor_frase_login"]
    ??
    "Nelson Mandela";

$colorPrincipal =
    $configuracionLogin["color_principal"]
    ??
    "#0c56f5";

$colorSecundario =
    $configuracionLogin["color_secundario"]
    ??
    "#7c2cff";

if (!preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $colorPrincipal)) {
    $colorPrincipal = "#0c56f5";
}

if (!preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $colorSecundario)) {
    $colorSecundario = "#7c2cff";
}

$opacidadFondo =
    (float) (
        $configuracionLogin["opacidad_fondo_login"]
        ??
        0.74
    );

$opacidadFondo =
    max(0.20, min(0.95, $opacidadFondo));

$opacidadFondoSecundaria =
    max(0.10, $opacidadFondo - 0.08);

$intervaloCarrusel =
    (int) (
        $configuracionLogin["intervalo_carrusel"]
        ??
        5000
    );

$intervaloCarrusel =
    max(2500, min(20000, $intervaloCarrusel));

$mostrarCarrusel =
    !isset($configuracionLogin["mostrar_carrusel_login"])
    ||
    (int) $configuracionLogin["mostrar_carrusel_login"] === 1;

$mostrarEnlaces =
    !isset($configuracionLogin["mostrar_enlaces_login"])
    ||
    (int) $configuracionLogin["mostrar_enlaces_login"] === 1;

$rutaLogo =
    loginRutaPublica(
        (string) ($configuracionLogin["logo"] ?? ""),
        URL_BASE . "assets/img/logo_institucional.png"
    );

$rutaFondo =
    loginRutaPublica(
        (string) ($configuracionLogin["fondo_login"] ?? ""),
        URL_BASE . "assets/img/fondo_login.jpg"
    );

$redesLogin = [
    [
        "nombre" => "Facebook",
        "clase" => "facebook",
        "texto" => "f",
        "url" => loginUrlExterna($configuracionLogin["facebook_url"] ?? "")
    ],
    [
        "nombre" => "Instagram",
        "clase" => "instagram",
        "texto" => "◎",
        "url" => loginUrlExterna($configuracionLogin["instagram_url"] ?? "")
    ],
    [
        "nombre" => "YouTube",
        "clase" => "youtube",
        "texto" => "▶",
        "url" => loginUrlExterna($configuracionLogin["youtube_url"] ?? "")
    ],
    [
        "nombre" => "WhatsApp",
        "clase" => "whatsapp",
        "texto" => "W",
        "url" => loginUrlExterna($configuracionLogin["whatsapp_url"] ?? "")
    ]
];

$enlacesLogin = [
    [
        "titulo" => "Página web",
        "icono" => "🌐",
        "url" => loginUrlExterna($configuracionLogin["pagina_web"] ?? "")
    ],
    [
        "titulo" => "Facebook",
        "icono" => "f",
        "url" => loginUrlExterna($configuracionLogin["facebook_url"] ?? "")
    ],
    [
        "titulo" => "Instagram",
        "icono" => "◎",
        "url" => loginUrlExterna($configuracionLogin["instagram_url"] ?? "")
    ],
    [
        "titulo" => "YouTube",
        "icono" => "▶",
        "url" => loginUrlExterna($configuracionLogin["youtube_url"] ?? "")
    ],
    [
        "titulo" => "WhatsApp",
        "icono" => "W",
        "url" => loginUrlExterna($configuracionLogin["whatsapp_url"] ?? "")
    ],
    [
        "titulo" => "Ubicación",
        "icono" => "⌖",
        "url" => loginUrlExterna($configuracionLogin["google_maps_url"] ?? "")
    ],
    [
        "titulo" => "Prospecto",
        "icono" => "▤",
        "url" => loginUrlExterna($configuracionLogin["prospecto_url"] ?? "")
    ],
    [
        "titulo" => "Cronograma",
        "icono" => "▣",
        "url" => loginUrlExterna($configuracionLogin["cronograma_url"] ?? "")
    ],
    [
        "titulo" => "Resultados",
        "icono" => "▥",
        "url" => loginUrlExterna($configuracionLogin["resultados_url"] ?? "")
    ]
];

try {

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

    $sqlCarrusel = "SELECT
            cl.id_carrusel,
            cl.descripcion,
            cl.imagen,
            cl.orden,
            {$campoDuracion},
            {$campoModalidad},
            {$campoTurno},
            c.id_carrera,
            c.codigo,
            c.nombre AS carrera,
            c.vacantes
         FROM carrusel_login cl
         INNER JOIN carreras c
            ON c.id_carrera = cl.id_carrera
         WHERE cl.activo = 1
           AND c.estado = 1
         ORDER BY
            cl.orden ASC,
            c.codigo ASC";

    $carruselLogin = $pdo->query($sqlCarrusel)->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $errorCarruselLogin) {

    error_log(
        "Login - carrusel: "
        . $errorCarruselLogin->getMessage()
    );

    $carruselLogin = [];
}

try {

    $estadisticasLogin = $pdo->query(
        "SELECT
            (
                SELECT COUNT(*)
                FROM carreras
                WHERE estado = 1
            ) AS carreras,
            (
                SELECT COUNT(*)
                FROM postulantes
            ) AS postulantes,
            (
                SELECT COALESCE(SUM(vacantes), 0)
                FROM carreras
                WHERE estado = 1
            ) AS vacantes,
            (
                SELECT COUNT(*)
                FROM postulantes
                WHERE estado_postulacion = 'ADMITIDO'
            ) AS admitidos,
            (
                SELECT COUNT(*)
                FROM pagos
                WHERE estado = 'PAGADO'
            ) AS pagos"
    )->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $errorEstadisticasLogin) {

    error_log(
        "Login - estadísticas: "
        .
        $errorEstadisticasLogin->getMessage()
    );

    $estadisticasLogin = [
        "carreras" => 0,
        "postulantes" => 0,
        "vacantes" => 0,
        "admitidos" => 0,
        "pagos" => 0
    ];
}

try {

    $listaCarrerasLogin = $pdo->query(
        "SELECT codigo, nombre
         FROM carreras
         WHERE estado = 1
         ORDER BY codigo
         LIMIT 6"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $errorListaCarreras) {

    $listaCarrerasLogin = [];
}


?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Acceso | <?= loginEscapar($nombreSistema) ?>
    </title>

    <link
        rel="stylesheet"
        href="<?= URL_BASE ?>assets/css/login-v7.css?v=<?= loginVersionArchivo(__DIR__ . '/assets/css/login-v7.css') ?>"
    >

    <style>

        :root {
            --primary:
                <?= loginEscapar($colorPrincipal) ?>;

            --secondary:
                <?= loginEscapar($colorSecundario) ?>;

            --background-overlay:
                <?= number_format($opacidadFondo, 2, ".", "") ?>;
        }

        body {
            background-image:
                linear-gradient(
                    rgba(0, 20, 52, var(--background-overlay)),
                    rgba(0, 34, 82, <?= number_format($opacidadFondoSecundaria, 2, ".", "") ?>)
                ),
                url("<?= loginEscapar($rutaFondo) ?>");
        }

    </style>

</head>

<body>

<main class="admission-login">

    <section class="public-area">

        <header class="institution-header">

            <div class="institution-identity">

                <img
                    src="<?= loginEscapar($rutaLogo) ?>"
                    alt="Logo institucional"
                    class="institution-logo"
                >

                <div>

                    <span class="institution-type">
                        Instituto de Educación Superior Tecnológico Público
                    </span>

                    <h1>
                        <?= loginEscapar($nombreInstitucion) ?>
                    </h1>

                    <p>
                        <?= loginEscapar($lemaInstitucional) ?>
                    </p>

                </div>

            </div>

            <div class="header-status">

                <div class="date-time-box">

                    <div>
                        <span class="status-icon">
                            ▣
                        </span>

                        <strong id="fechaActual">
                            Cargando fecha...
                        </strong>
                    </div>

                    <div>
                        <span class="status-icon">
                            ◷
                        </span>

                        <strong id="horaActual">
                            --:--:--
                        </strong>

                        <span class="online-dot"></span>

                        <small>
                            Sistema en línea
                        </small>
                    </div>

                </div>

                <?php if ($mostrarEnlaces): ?>

                    <nav
                        class="social-links"
                        aria-label="Redes sociales"
                    >

                        <?php foreach ($redesLogin as $red): ?>

                            <?php if ($red["url"] !== ""): ?>

                                <a
                                    href="<?= loginEscapar($red["url"]) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    title="<?= loginEscapar($red["nombre"]) ?>"
                                    class="<?= loginEscapar($red["clase"]) ?>"
                                >
                                    <?= loginEscapar($red["texto"]) ?>
                                </a>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </nav>

                <?php endif; ?>

            </div>

        </header>

        <?php if ($mostrarCarrusel && $carruselLogin): ?>

            <section
                class="career-carousel"
                id="careerCarousel"
                data-interval="<?= $intervaloCarrusel ?>"
            >

                <div class="carousel-stage">

                    <?php foreach ($carruselLogin as $indice => $carrera): ?>

                        <article
                            class="career-slide <?= $indice === 0 ? "active" : "" ?>"
                            data-index="<?= $indice ?>"
                        >

                            <img
                                src="<?= loginEscapar(
                                    URL_BASE
                                    .
                                    ltrim(
                                        str_replace(
                                            "\\",
                                            "/",
                                            $carrera["imagen"]
                                        ),
                                        "/"
                                    )
                                ) ?>"
                                alt="<?= loginEscapar($carrera["carrera"]) ?>"
                            >

                            <div class="career-shade"></div>

                            <div class="career-content">

                                <span class="career-code">
                                    <?= loginEscapar($carrera["codigo"]) ?>
                                </span>

                                <h2>
                                    <?= loginEscapar($carrera["carrera"]) ?>
                                </h2>

                                <div class="title-line"></div>

                                <p class="career-description">
                                    <?= loginEscapar(
                                        $carrera["descripcion"]
                                        ?: "Programa de estudios orientado a la formación profesional técnica."
                                    ) ?>
                                </p>

                                <div class="career-details">

                                    <div>

                                        <span class="detail-icon">
                                            ▣
                                        </span>

                                        <p>
                                            Duración
                                            <strong>
                                                <?= loginEscapar(
                                                    $carrera["duracion"]
                                                    ?: "3 años"
                                                ) ?>
                                            </strong>
                                        </p>

                                    </div>

                                    <div>

                                        <span class="detail-icon">
                                            ◉
                                        </span>

                                        <p>
                                            Modalidad
                                            <strong>
                                                <?= loginEscapar(
                                                    $carrera["modalidad"]
                                                    ?: "Presencial"
                                                ) ?>
                                            </strong>
                                        </p>

                                    </div>

                                    <div>

                                        <span class="detail-icon">
                                            ◷
                                        </span>

                                        <p>
                                            Turno
                                            <strong>
                                                <?= loginEscapar(
                                                    $carrera["turno"]
                                                    ?: "Diurno"
                                                ) ?>
                                            </strong>
                                        </p>

                                    </div>

                                    <div>

                                        <span class="detail-icon">
                                            ▰
                                        </span>

                                        <p>
                                            Vacantes
                                            <strong>
                                                <?= (int) $carrera["vacantes"] ?>
                                                disponibles
                                            </strong>
                                        </p>

                                    </div>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <button
                    type="button"
                    class="carousel-arrow previous"
                    id="careerPrevious"
                    aria-label="Carrera anterior"
                >
                    ‹
                </button>

                <button
                    type="button"
                    class="carousel-arrow next"
                    id="careerNext"
                    aria-label="Carrera siguiente"
                >
                    ›
                </button>

                <div
                    class="carousel-indicators"
                    id="careerIndicators"
                >

                    <?php foreach ($carruselLogin as $indice => $carrera): ?>

                        <button
                            type="button"
                            data-slide="<?= $indice ?>"
                            class="<?= $indice === 0 ? "active" : "" ?>"
                            aria-label="Mostrar carrera <?= $indice + 1 ?>"
                        ></button>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php else: ?>

            <section class="career-carousel empty-carousel">

                <div>

                    <h2>
                        <?= loginEscapar($nombreSistema) ?>
                    </h2>

                    <p>
                        Agregue imágenes de las carreras desde
                        Configuración → Login y Carrusel.
                    </p>

                </div>

            </section>

        <?php endif; ?>

        <section class="statistics-bar">

            <article>

                <span class="stat-icon blue">
                    ◈
                </span>

                <div>

                    <small>
                        Carreras
                    </small>

                    <strong>
                        <?= (int) ($estadisticasLogin["carreras"] ?? 0) ?>
                    </strong>

                    <p>
                        Disponibles
                    </p>

                </div>

            </article>

            <article>

                <span class="stat-icon violet">
                    ●
                </span>

                <div>

                    <small>
                        Postulantes
                    </small>

                    <strong>
                        <?= (int) ($estadisticasLogin["postulantes"] ?? 0) ?>
                    </strong>

                    <p>
                        Registrados
                    </p>

                </div>

            </article>

            <article>

                <span class="stat-icon green">
                    ▰
                </span>

                <div>

                    <small>
                        Vacantes totales
                    </small>

                    <strong>
                        <?= (int) ($estadisticasLogin["vacantes"] ?? 0) ?>
                    </strong>

                    <p>
                        Disponibles
                    </p>

                </div>

            </article>

            <article>

                <span class="stat-icon purple">
                    ✓
                </span>

                <div>

                    <small>
                        Admitidos
                    </small>

                    <strong>
                        <?= (int) ($estadisticasLogin["admitidos"] ?? 0) ?>
                    </strong>

                    <p>
                        Este proceso
                    </p>

                </div>

            </article>

            <article>

                <span class="stat-icon orange">
                    $
                </span>

                <div>

                    <small>
                        Pagos realizados
                    </small>

                    <strong>
                        <?= (int) ($estadisticasLogin["pagos"] ?? 0) ?>
                    </strong>

                    <p>
                        Confirmados
                    </p>

                </div>

            </article>

        </section>

        <section class="information-cards">

            <article class="information-card process-card">

                <h3>
                    <span>▣</span>
                    Proceso de Admisión
                    <?= loginEscapar((string) $periodoAdmision) ?>
                </h3>

                <ul>

                    <li>
                        Inscripciones
                        <?= $estadoProceso === "ABIERTO"
                            ? "abiertas"
                            : "según cronograma"
                        ?>
                    </li>

                    <li>
                        Examen de admisión programado
                    </li>

                    <li>
                        Resultados transparentes y justos
                    </li>

                    <li>
                        Formación de calidad garantizada
                    </li>

                </ul>

                <?php if (!empty($configuracionLogin["cronograma_url"])): ?>

                    <a
                        href="<?= loginEscapar($configuracionLogin["cronograma_url"]) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="information-button"
                    >
                        Ver cronograma →
                    </a>

                <?php endif; ?>

            </article>

            <article class="information-card careers-card">

                <h3>
                    <span>▣</span>
                    Nuestras carreras
                </h3>

                <ul>

                    <?php foreach ($listaCarrerasLogin as $carrera): ?>

                        <li>
                            <?= loginEscapar($carrera["nombre"]) ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

                <?php if (!empty($configuracionLogin["prospecto_url"])): ?>

                    <a
                        href="<?= loginEscapar($configuracionLogin["prospecto_url"]) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="information-button"
                    >
                        Ver todas las carreras →
                    </a>

                <?php endif; ?>

            </article>

            <article class="information-card contact-card">

                <h3>
                    <span>⌖</span>
                    Contacto y ubicación
                </h3>

                <ul>

                    <li>
                        <?= loginEscapar(
                            $configuracionLogin["direccion"]
                            ??
                            "Huancané - Puno - Perú"
                        ) ?>
                    </li>

                    <li>
                        <?= loginEscapar(
                            $configuracionLogin["telefono"]
                            ??
                            "Oficina de Admisión"
                        ) ?>
                    </li>

                    <li>
                        <?= loginEscapar(
                            $configuracionLogin["correo_admision"]
                            ??
                            $configuracionLogin["correo"]
                            ??
                            "Correo institucional"
                        ) ?>
                    </li>

                    <li>
                        <?= loginEscapar(
                            $configuracionLogin["pagina_web"]
                            ??
                            "Página web institucional"
                        ) ?>
                    </li>

                </ul>

                <?php if (!empty($configuracionLogin["google_maps_url"])): ?>

                    <a
                        href="<?= loginEscapar($configuracionLogin["google_maps_url"]) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="information-button"
                    >
                        Ver ubicación →
                    </a>

                <?php endif; ?>

            </article>

        </section>

    </section>

    <aside class="access-area">

        <section class="login-card">

            <header>

                <img
                    src="<?= loginEscapar($rutaLogo) ?>"
                    alt="Logo institucional"
                >

                <span class="access-badge">
                    Acceso institucional
                </span>

                <h2>
                    Sistema de Gestión
                    <strong>
                        de Admisión
                    </strong>
                </h2>

                <p>
                    <?= loginEscapar($textoBienvenida) ?>
                </p>

            </header>

            <?php if (isset($_GET["expirada"])): ?>

                <div class="alert warning">

                    Su sesión expiró por inactividad.
                    Inicie sesión nuevamente.

                </div>

            <?php endif; ?>

            <?php if ($error !== ""): ?>

                <div class="alert danger">

                    <?= loginEscapar($error) ?>

                </div>

            <?php endif; ?>

            <form
                method="POST"
                autocomplete="off"
                class="access-form"
                id="formLogin"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= loginEscapar($_SESSION["csrf_login"]) ?>"
                >

                <div class="login-field">

                    <label for="usuario">
                        Usuario
                    </label>

                    <div class="login-input">

                        <span>
                            ♙
                        </span>

                        <input
                            type="text"
                            name="usuario"
                            id="usuario"
                            value="<?= loginEscapar($usuarioIngresado) ?>"
                            maxlength="50"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            placeholder="Ingrese su usuario"
                            autofocus
                            required
                        >

                    </div>

                </div>

                <div class="login-field">

                    <label for="password">
                        Contraseña
                    </label>

                    <div class="login-input">

                        <span>
                            ♙
                        </span>

                        <input
                            type="password"
                            name="password"
                            id="password"
                            maxlength="255"
                            autocomplete="current-password"
                            placeholder="Ingrese su contraseña"
                            required
                        >

                        <button
                            type="button"
                            id="togglePassword"
                            class="password-toggle"
                            aria-label="Mostrar u ocultar contraseña"
                            aria-pressed="false"
                        >
                            ◉
                        </button>

                    </div>

                </div>

                <div class="form-options">

                    <label>

                        <input
                            type="checkbox"
                            id="recordarUsuario"
                        >

                        Recordar usuario en este equipo

                    </label>

                    <span class="password-help">
                        ¿Olvidó su contraseña?
                    </span>

                </div>

                <button
                    type="submit"
                    class="submit-login"
                    id="btnIngresar"
                >

                    <span>
                        🔒
                    </span>

                    Ingresar al sistema

                    <strong>
                        →
                    </strong>

                </button>

            <div class="text-center mt-3"><a href="<?= URL_BASE ?>recuperar_password.php">¿Olvidó su contraseña?</a></div>
</form>

            <footer>

                <span>
                    <?= loginEscapar($nombreInstitucion) ?>
                </span>

                <small>
                    Versión
                    <?= loginEscapar(
                        defined("VERSION")
                            ? VERSION
                            : "7.0"
                    ) ?>
                    -
                    <?= loginEscapar((string) $periodoAdmision) ?>
                </small>

            </footer>

        </section>

        <blockquote class="institution-quote">

            <span>
                “
            </span>

            <p>
                <?= loginEscapar($fraseLogin) ?>
            </p>

            <cite>
                — <?= loginEscapar($autorFrase) ?>
            </cite>

        </blockquote>

    </aside>

    <?php if ($mostrarEnlaces): ?>

        <nav class="institutional-links">

            <strong>
                ▣ Enlaces institucionales
            </strong>

            <?php foreach ($enlacesLogin as $enlace): ?>

                <?php if ($enlace["url"] !== ""): ?>

                    <a
                        href="<?= loginEscapar($enlace["url"]) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <span>
                            <?= loginEscapar($enlace["icono"]) ?>
                        </span>

                        <?= loginEscapar($enlace["titulo"]) ?>
                    </a>

                <?php endif; ?>

            <?php endforeach; ?>

        </nav>

    <?php endif; ?>

    <footer class="system-footer">

        <div>

            <span class="footer-icon">
                ◇
            </span>

            <p>
                <strong>
                    Sistema seguro
                </strong>

                Tu información está protegida
            </p>

        </div>

        <div>

            <span class="footer-icon">
                ▣
            </span>

            <p>
                <strong>
                    Privacidad
                </strong>

                Cumplimos con la protección de datos
            </p>

        </div>

        <div>

            <span class="footer-icon">
                ◉
            </span>

            <p>
                <strong>
                    Soporte técnico
                </strong>

                Estamos para ayudarte
            </p>

        </div>

        <small>
            © <?= date("Y") ?>
            <?= loginEscapar($nombreInstitucion) ?>.
            Todos los derechos reservados.
        </small>

    </footer>

</main>

<script
    src="<?= URL_BASE ?>assets/js/login-v7.js?v=<?= loginVersionArchivo(__DIR__ . '/assets/js/login-v7.js') ?>"
></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("formLogin");
    const user = document.getElementById("usuario");
    const pass = document.getElementById("password");
    const remember = document.getElementById("recordarUsuario");
    const submit = document.getElementById("btnIngresar");
    const toggle = document.getElementById("togglePassword");

    try {
        const saved = localStorage.getItem("admision_usuario_recordado");
        if (saved && user && user.value === "") {
            user.value = saved;
            if (remember) remember.checked = true;
        }
    } catch (error) {
        console.warn("No fue posible leer el usuario recordado.", error);
    }

    if (toggle && pass) {
        toggle.addEventListener("click", function () {
            const show = pass.type === "password";
            pass.type = show ? "text" : "password";
            toggle.setAttribute("aria-pressed", show ? "true" : "false");
        });
    }

    if (form) {
        form.addEventListener("submit", function () {
            try {
                if (remember && remember.checked && user) {
                    localStorage.setItem(
                        "admision_usuario_recordado",
                        user.value.trim()
                    );
                } else {
                    localStorage.removeItem("admision_usuario_recordado");
                }
            } catch (error) {
                console.warn("No fue posible guardar el usuario.", error);
            }

            if (submit) {
                submit.disabled = true;
                submit.innerHTML = "<span>⏳</span> Validando acceso...";
            }
        });
    }
});
</script>

</body>
</html>