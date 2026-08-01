<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carnets/carnet.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/config.php";

verificarSesion();

$pdo = Conexion::obtener();

function eCarnet(mixed $valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function rutaPublicaCarnet(
    string $ruta,
    string $predeterminada
): string {

    $ruta = trim($ruta);

    if ($ruta === "") {
        return $predeterminada;
    }

    $rutaNormalizada = ltrim(
        str_replace("\\", "/", $ruta),
        "/"
    );

    if (
        str_contains($rutaNormalizada, "../")
        || str_contains($rutaNormalizada, "..\\")
    ) {
        return $predeterminada;
    }

    $rutaFisica =
        realpath(
            __DIR__
            . "/../"
            . $rutaNormalizada
        );

    $raizProyecto =
        realpath(__DIR__ . "/../");

    if (
        $rutaFisica === false
        || $raizProyecto === false
        || !str_starts_with(
            $rutaFisica,
            $raizProyecto . DIRECTORY_SEPARATOR
        )
        || !is_file($rutaFisica)
    ) {
        return $predeterminada;
    }

    return URL_BASE . $rutaNormalizada;
}

/*
|--------------------------------------------------------------------------
| Obtener el ID del postulante
|--------------------------------------------------------------------------
*/

$idPostulante = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idPostulante || $idPostulante <= 0) {

    $_SESSION["error"] = "El postulante solicitado no es válido.";

    header(
        "Location: " .
        URL_BASE .
        "postulantes/listar.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Seguridad de acceso
|--------------------------------------------------------------------------
| El Administrador y el Docente pueden consultar cualquier carnet.
| El rol Usuario solo puede consultar el carnet asociado a su sesión,
| cuando existe un id_postulante vinculado.
|--------------------------------------------------------------------------
*/

if (
    esUsuario()
    && (
        empty($_SESSION["id_postulante"])
        || (int) $_SESSION["id_postulante"] !== $idPostulante
    )
) {

    $_SESSION["error"] =
        "No tiene permiso para consultar este carnet.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "index.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Consultar los datos institucionales
|--------------------------------------------------------------------------
*/

try {

    $configuracion = $pdo->query(
        "SELECT
            nombre_institucion,
            nombre_sistema,
            direccion,
            telefono,
            correo,
            pagina_web,
            logo,
            nombre_director,
            firma_director,
            periodo_admision
         FROM configuracion
         ORDER BY id_configuracion ASC
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al cargar la configuración del carnet: "
        .
        $error->getMessage()
    );

    $configuracion = false;
}

if (!$configuracion) {

    $configuracion = [
        "nombre_institucion" => "IESTP Huancané",
        "nombre_sistema" => "Sistema de Gestión de Admisión",
        "direccion" => "Huancané - Puno - Perú",
        "telefono" => "",
        "correo" => "",
        "pagina_web" => "",
        "logo" => "assets/img/logo.png",
        "nombre_director" => "Director General",
        "firma_director" => "",
        "periodo_admision" => date("Y")
    ];
}

/*
|--------------------------------------------------------------------------
| Consultar los datos del postulante
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        p.id_postulante,
        p.codigo_postulante,
        p.dni,
        p.apellido_paterno,
        p.apellido_materno,
        p.nombres,
        p.fecha_nacimiento,
        p.sexo,
        p.correo,
        p.celular,
        p.direccion,
        p.foto,
        p.estado_postulacion,
        p.fecha_registro,
        c.codigo AS codigo_carrera,
        c.nombre AS carrera,
        c.color_carnet
    FROM postulantes p
    INNER JOIN carreras c
        ON p.id_carrera = c.id_carrera
    WHERE p.id_postulante = ?
    LIMIT 1
";

try {

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $idPostulante
    ]);

    $postulante = $stmt->fetch(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $error) {

    error_log(
        "Error al consultar los datos del carnet: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] =
        "No fue posible cargar los datos del carnet.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}

if (!$postulante) {

    $_SESSION["error"] = "El postulante no existe.";

    header(
        "Location: " .
        URL_BASE .
        "postulantes/listar.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Preparar datos
|--------------------------------------------------------------------------
*/

$nombreCompleto = trim(
    $postulante["apellido_paterno"] . " " .
    $postulante["apellido_materno"] . ", " .
    $postulante["nombres"]
);

$codigoPostulante =
    $postulante["codigo_postulante"]
    ?: (
        "ADM-" .
        date("Y") .
        "-" .
        str_pad(
            (string) $postulante["id_postulante"],
            6,
            "0",
            STR_PAD_LEFT
        )
    );

$rutaFoto = URL_BASE . "assets/img/sin_foto.png";

/*
|--------------------------------------------------------------------------
| Fotografía
|--------------------------------------------------------------------------
| Primero se busca la imagen guardada con el DNI: fotos/74347189.jpg.
| Si no existe, se utiliza el nombre registrado en la base de datos.
|--------------------------------------------------------------------------
*/

$fotoPorDni =
    __DIR__
    .
    "/../fotos/"
    .
    $postulante["dni"]
    .
    ".jpg";

if (is_file($fotoPorDni)) {

    $rutaFoto =
        URL_BASE
        .
        "fotos/"
        .
        rawurlencode(
            $postulante["dni"]
            .
            ".jpg"
        );

} elseif (!empty($postulante["foto"])) {

    $nombreFoto = basename(
        (string) $postulante["foto"]
    );

    $fotoFisica =
        __DIR__
        .
        "/../fotos/"
        .
        $nombreFoto;

    if (is_file($fotoFisica)) {

        $rutaFoto =
            URL_BASE
            .
            "fotos/"
            .
            rawurlencode($nombreFoto);
    }
}

$rutaLogo = rutaPublicaCarnet(
    (string) ($configuracion["logo"] ?? ""),
    URL_BASE . "assets/img/logo.png"
);

$rutaFirma = "";

if (!empty($configuracion["firma_director"])) {

    $rutaFirmaTemporal = rutaPublicaCarnet(
        (string) $configuracion["firma_director"],
        ""
    );

    if ($rutaFirmaTemporal !== "") {
        $rutaFirma = $rutaFirmaTemporal;
    }
}

$periodo = trim(
    (string) (
        $configuracion["periodo_admision"]
        ?? date("Y")
    )
);

if ($periodo === "") {
    $periodo = date("Y");
}

$fechaRegistro = !empty($postulante["fecha_registro"])
    ? date(
        "d/m/Y",
        strtotime($postulante["fecha_registro"])
    )
    : date("d/m/Y");

$estado = strtoupper(
    trim(
        (string) (
            $postulante["estado_postulacion"]
            ?? "REGISTRADO"
        )
    )
);

if ($estado === "") {
    $estado = "REGISTRADO";
}

/* Color visual definido por el programa de estudios. */
$colorPrograma = strtoupper(trim((string) ($postulante["color_carnet"] ?? "#0D6EFD")));
if (!preg_match('/^#[0-9A-F]{6}$/', $colorPrograma)) {
    $paletaPrograma = ["#0D6EFD", "#198754", "#6F42C1", "#FD7E14", "#DC3545", "#0DCAF0", "#6B8E23", "#495057"];
    $indiceColor = abs(crc32((string) ($postulante["codigo_carrera"] ?? $postulante["carrera"]))) % count($paletaPrograma);
    $colorPrograma = $paletaPrograma[$indiceColor];
}

function ajustarColorCarnet(string $hex, int $porcentaje): string
{
    $hex = ltrim($hex, '#');
    $resultado = '#';
    for ($i = 0; $i < 3; $i++) {
        $valor = hexdec(substr($hex, $i * 2, 2));
        $valor = max(0, min(255, (int) round($valor * (100 + $porcentaje) / 100)));
        $resultado .= str_pad(dechex($valor), 2, '0', STR_PAD_LEFT);
    }
    return strtoupper($resultado);
}

$colorProgramaOscuro = ajustarColorCarnet($colorPrograma, -32);
$colorProgramaClaro = ajustarColorCarnet($colorPrograma, 38);

$claseEstado = "estado-registrado";

if ($estado === "ADMITIDO") {

    $claseEstado = "estado-admitido";

} elseif ($estado === "NO ADMITIDO") {

    $claseEstado = "estado-no-admitido";

} elseif ($estado === "EVALUADO") {

    $claseEstado = "estado-evaluado";
}

/*
|--------------------------------------------------------------------------
| Valor del código de barras
|--------------------------------------------------------------------------
| El lector devolverá exactamente el DNI del postulante.
|--------------------------------------------------------------------------
*/

$valorCodigoBarras = $postulante["dni"];

/*
|--------------------------------------------------------------------------
| URL que abrirá el código QR
|--------------------------------------------------------------------------
*/

$urlVerificacion =
    URL_PUBLICA_QR .
    "verificar.php?codigo=" .
    rawurlencode($codigoPostulante);

$modoImpresion =
    isset($_GET["imprimir"])
    &&
    $_GET["imprimir"] === "1";

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1">

    <title>
        Carnet <?= eCarnet($codigoPostulante) ?>
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        rel="stylesheet">

    <style>

        :root{
            --azul:<?= eCarnet($colorProgramaOscuro) ?>;
            --azul2:<?= eCarnet($colorPrograma) ?>;
            --dorado:<?= eCarnet($colorProgramaClaro) ?>;
            --programa:<?= eCarnet($colorPrograma) ?>;
            --verde:#168532;
            --blanco:#ffffff;
            --linea:#cfd5dc;
            --texto:#111111;
        }

        *{
            box-sizing:border-box;
        }

        html,
        body{
            margin:0;
            min-height:100%;
        }

        body{
            padding:22px;
            background:
                radial-gradient(circle at top, #ffffff 0, #eef2f6 52%, #e4eaf0 100%);
            color:var(--texto);
            font-family:Arial,Helvetica,sans-serif;
            overflow-x:auto;
        }

        .barra-acciones{
            width:100%;
            max-width:190mm;
            margin:0 auto 20px;
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:12px;
            flex-wrap:wrap;
        }

        .contenedor-carnets{
            width:100%;
            max-width:190mm;
            margin:0 auto;
            display:grid;
            grid-template-columns:repeat(2,85.6mm);
            justify-content:center;
            align-items:start;
            gap:5mm;
            padding:2mm;
        }

        .carnet{
            position:relative;
            width:85.6mm;
            height:53.98mm;
            flex:0 0 85.6mm;
            overflow:hidden;
            border:.18mm solid rgba(0,0,0,.16);
            border-radius:3mm;
            background:#fff;
            box-shadow:0 2.8mm 8mm rgba(0,32,62,.19);
            isolation:isolate;
        }

        .carnet::before{
            content:"";
            position:absolute;
            left:0;
            right:0;
            bottom:0;
            height:1.45mm;
            z-index:8;
            background:linear-gradient(90deg,var(--azul),var(--programa),var(--dorado));
        }

        .carnet::after{
            content:"";
            position:absolute;
            inset:0;
            z-index:-3;
            pointer-events:none;
            background:
                radial-gradient(circle at 60% 58%,rgba(0,40,77,.035),transparent 29%),
                repeating-linear-gradient(135deg,rgba(0,40,77,.012) 0,rgba(0,40,77,.012) .12mm,transparent .12mm,transparent 1.5mm);
        }

        /* FRENTE */
        .carnet-frente{
            background:
                linear-gradient(145deg, rgba(255,255,255,.97), rgba(255,255,255,.92)),
                linear-gradient(135deg, var(--programa), var(--azul));
        }

        .encabezado-frente{
            position:relative;
            height:12.4mm;
            display:flex;
            align-items:center;
            padding:1.45mm 2.5mm;
            background:var(--azul);
            border-bottom:.55mm solid var(--dorado);
            color:#fff;
        }

        .encabezado-frente::after{
            content:"";
            position:absolute;
            right:17.7mm;
            top:0;
            width:8.2mm;
            height:12.4mm;
            background:#fff;
            clip-path:polygon(76% 0,100% 0,30% 100%,0 100%);
        }

        .logo-institucion{
            width:10.4mm;
            height:10.4mm;
            flex:0 0 auto;
            object-fit:contain;
            filter:drop-shadow(0 .25mm .35mm rgba(0,0,0,.22));
        }

        .datos-institucion{
            min-width:0;
            padding-left:1.9mm;
        }

        .nombre-institucion{
            margin:0;
            max-width:48mm;
            overflow:hidden;
            color:#fff;
            font-size:3.85mm;
            line-height:1;
            font-weight:900;
            text-transform:uppercase;
            white-space:nowrap;
            text-overflow:ellipsis;
        }

        .subtitulo-institucion{
            margin:.7mm 0 0;
            color:var(--dorado);
            font-size:1.92mm;
            line-height:1;
            font-weight:900;
            text-transform:uppercase;
        }

        .periodo-frente{
            position:absolute;
            top:1.6mm;
            right:2.15mm;
            z-index:5;
            width:14.8mm;
            color:var(--azul);
            text-align:center;
            font-size:2.7mm;
            line-height:1.03;
            font-weight:900;
            text-transform:uppercase;
        }

        .contenido-frente{
            position:relative;
            height:41.58mm;
            display:grid;
            grid-template-columns:20.5mm minmax(0,1fr);
            gap:2.55mm;
            padding:2.35mm 2.55mm 2.55mm;
        }

        .contenido-frente::after{
            content:"";
            position:absolute;
            left:0;
            right:0;
            bottom:0;
            height:6.3mm;
            z-index:-1;
            background:var(--azul);
            border-top:.45mm solid var(--dorado);
            clip-path:polygon(0 25%,36% 8%,76% 22%,100% 8%,100% 100%,0 100%);
        }

        .columna-foto{
            display:flex;
            flex-direction:column;
            align-items:stretch;
        }

        .foto-postulante{
            width:19.8mm;
            height:25.5mm;
            object-fit:cover;
            object-position:center top;
            border:.38mm solid #ccd3da;
            border-radius:2mm;
            background:#f3f3f3;
            box-shadow:0 .8mm 2mm rgba(0,0,0,.16);
        }

        .codigo-debajo-foto{
            min-height:8.3mm;
            margin-top:1.15mm;
            padding:1.05mm .75mm;
            display:flex;
            align-items:center;
            justify-content:center;
            border-radius:1.45mm;
            background:linear-gradient(145deg,var(--azul),#075fa9);
            color:#fff;
            text-align:center;
            font-size:2.05mm;
            line-height:1.13;
            font-weight:900;
            overflow-wrap:anywhere;
        }

        .datos-postulante{
            min-width:0;
            display:flex;
            flex-direction:column;
        }

        .tipo-carnet{
            align-self:flex-start;
            margin:0 0 1.15mm;
            padding:.95mm 2.2mm;
            border-radius:1.2mm;
            background:var(--azul);
            color:#fff;
            font-size:2.2mm;
            line-height:1;
            font-weight:900;
            letter-spacing:.08mm;
            text-transform:uppercase;
        }

        .nombre-postulante{
            min-height:8.6mm;
            margin:0 0 .8mm;
            overflow:hidden;
            color:var(--azul);
            font-size:3.35mm;
            line-height:1.08;
            font-weight:900;
            text-transform:uppercase;
        }

        .fila-dato{
            display:grid;
            grid-template-columns:12.7mm minmax(0,1fr);
            gap:1.2mm;
            margin-bottom:.58mm;
            padding-bottom:.48mm;
            border-bottom:.22mm solid var(--dorado);
            font-size:2.08mm;
            line-height:1.2;
        }

        .etiqueta{
            color:var(--azul);
            font-weight:900;
        }

        .valor{
            min-width:0;
            overflow:hidden;
            color:#111;
            font-weight:700;
            overflow-wrap:anywhere;
        }

        .zona-codigos{
            margin-top:auto;
            display:grid;
            grid-template-columns:13.8mm minmax(0,1fr);
            align-items:end;
            gap:1.65mm;
        }

        #codigoQr{
            width:13.25mm;
            height:13.25mm;
            padding:.42mm;
            border:.25mm solid #1c1c1c;
            border-radius:.65mm;
            background:#fff;
        }

        #codigoQr img,
        #codigoQr canvas{
            display:block;
            width:100%!important;
            height:100%!important;
        }

        .contenedor-barra{
            min-width:0;
            overflow:hidden;
            text-align:center;
        }

        #codigoBarras{
            display:block;
            width:100%;
            height:10.8mm;
            max-height:10.8mm;
            overflow:visible;
        }

        .codigo-error{
            width:100%;
            min-height:7mm;
            padding:.75mm;
            display:flex;
            align-items:center;
            justify-content:center;
            border:.22mm solid #ef9a9a;
            border-radius:1mm;
            background:#ffebee;
            color:#b71c1c;
            font-size:1.5mm;
            font-weight:800;
            text-align:center;
        }

        .codigo-error[hidden]{
            display:none!important;
        }

        /* REVERSO */
        .carnet-reverso{
            background:#fff;
        }

        .carnet-reverso::before{
            content:"";
            position:absolute;
            left:36mm;
            top:20mm;
            width:23mm;
            height:23mm;
            z-index:0;
            opacity:.045;
            background-image:var(--marca-agua);
            background-repeat:no-repeat;
            background-position:center;
            background-size:contain;
        }

        .encabezado-reverso{
            position:relative;
            z-index:2;
            height:12.4mm;
            display:flex;
            align-items:center;
            padding:1.45mm 2.55mm;
            background:var(--azul);
            color:#fff;
            border-bottom:.55mm solid var(--dorado);
        }

        .titulo-reverso{
            margin:0;
            color:#fff;
            font-size:3.72mm;
            line-height:1;
            font-weight:900;
        }

        .subtitulo-reverso{
            margin:.62mm 0 0;
            color:var(--dorado);
            font-size:1.72mm;
            line-height:1;
            font-weight:900;
            letter-spacing:.04mm;
            text-transform:uppercase;
        }

        .contenido-reverso{
            position:relative;
            z-index:1;
            height:41.58mm;
            padding:2.2mm 3.35mm 7.5mm;
        }

        .contenido-reverso::after{
            content:"";
            position:absolute;
            left:-1mm;
            right:-1mm;
            bottom:0;
            height:7mm;
            z-index:-1;
            background:var(--azul);
            border-top:.45mm solid var(--dorado);
            clip-path:polygon(0 28%,38% 45%,69% 10%,100% 25%,100% 100%,0 100%);
        }

        .fila-reverso{
            display:grid;
            grid-template-columns:29mm minmax(0,1fr);
            gap:1.7mm;
            align-items:center;
            min-height:6.9mm;
            padding:1.05mm 0;
            border-bottom:.22mm solid var(--linea);
            font-size:2.3mm;
        }

        .fila-reverso .etiqueta{
            color:var(--azul);
            font-weight:900;
        }

        .estado{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-width:19.5mm;
            padding:.88mm 2mm;
            border-radius:1.35mm;
            font-size:2.05mm;
            font-weight:900;
        }

        .estado-registrado{
            background:#d8e8fa;
            color:#07549a;
        }

        .estado-evaluado{
            background:#fff0bd;
            color:#7b5600;
        }

        .estado-admitido{
            background:#d8f2dd;
            color:var(--verde);
        }

        .estado-no-admitido{
            background:#fde0e0;
            color:#b3261e;
        }

        .zona-firma{
            display:grid;
            grid-template-columns:minmax(0,1fr) 32mm;
            gap:3.6mm;
            align-items:end;
            margin-top:2.4mm;
        }

        .advertencia{
            color:#111;
            font-size:1.78mm;
            line-height:1.35;
            text-align:justify;
        }

        .firma-director{
            text-align:center;
            padding:1mm 1.2mm .8mm;
            border-radius:1.2mm;
            background:rgba(255,255,255,.92);
        }

        .imagen-firma{
            display:block;
            width:26mm;
            height:8mm;
            margin:0 auto .4mm;
            object-fit:contain;
        }

        .linea-firma{
            margin-top:.2mm;
            padding-top:.65mm;
            border-top:.45mm solid #111;
            color:#071d33;
            font-size:2.15mm;
            line-height:1.15;
            font-weight:900;
            letter-spacing:.06mm;
            text-align:center;
            text-transform:none;
        }

        .pie-reverso{
            position:absolute;
            left:3mm;
            right:3mm;
            bottom:1.15mm;
            z-index:4;
            overflow:hidden;
            color:#fff;
            font-size:1.55mm;
            font-weight:700;
            text-align:left;
            white-space:nowrap;
            text-overflow:ellipsis;
        }

        @media(max-width:760px){
            body{
                padding:12px;
            }

            .barra-acciones{
                max-width:85.6mm;
            }

            .contenedor-carnets{
                max-width:85.6mm;
                grid-template-columns:85.6mm;
                gap:6mm;
                padding:0;
            }
        }

        @media print{
            @page{
                size:A4 landscape;
                margin:10mm;
            }

            html,
            body{
                width:auto;
                height:auto;
                margin:0;
                padding:0;
                background:#fff;
            }

            .no-imprimir{
                display:none!important;
            }

            .contenedor-carnets{
                width:auto;
                max-width:none;
                display:grid;
                grid-template-columns:85.6mm 85.6mm;
                justify-content:center;
                align-items:start;
                gap:5mm;
                overflow:visible;
                margin:0;
                padding:0;
            }

            .carnet{
                width:85.6mm;
                height:53.98mm;
                flex:none;
                margin:0;
                overflow:hidden;
                border:.18mm solid #bbb;
                border-radius:2.5mm;
                box-shadow:none;
                break-inside:avoid;
                page-break-inside:avoid;
                print-color-adjust:exact;
                -webkit-print-color-adjust:exact;
            }
        }

    </style>

</head>

<body>

<div class="barra-acciones no-imprimir">

    <div>

        <h3 class="mb-1">
            <i class="fa-solid fa-id-card"></i>
            Carnet del Postulante
        </h3>

        <div class="text-muted">

            <?= eCarnet($codigoPostulante) ?>

        </div>

    </div>

    <div class="d-flex gap-2 flex-wrap">

        <?php if (esUsuarioInterno()) { ?>

            <a
                href="<?= URL_BASE ?>postulantes/listar.php"
                class="btn btn-secondary">

                <i class="fa-solid fa-arrow-left"></i>
                Volver

            </a>

        <?php } else { ?>

            <a
                href="<?= URL_BASE ?>clientes/mi_perfil.php"
                class="btn btn-secondary">

                <i class="fa-solid fa-arrow-left"></i>
                Volver

            </a>

        <?php } ?>

        <button
            type="button"
            class="btn btn-primary"
            onclick="window.print()">

            <i class="fa-solid fa-print"></i>
            Imprimir / Guardar PDF

        </button>

    </div>

</div>

<div class="contenedor-carnets">

    <!-- ==================== FRENTE ==================== -->

    <section class="carnet carnet-frente">

        <div class="periodo-frente">

            ADMISIÓN
            <?= eCarnet($periodo) ?>

        </div>

        <header class="encabezado-frente">

          <img
    src="<?= eCarnet($rutaLogo) ?>"
    alt="Logo institucional"
    class="logo-institucion"
    onerror="this.style.visibility='hidden'">

            <div class="datos-institucion">

                <h1 class="nombre-institucion">

                    <?= htmlspecialchars(
                        $configuracion["nombre_institucion"]
                    ) ?>

                </h1>

                <p class="subtitulo-institucion">

                    Carnet oficial de postulante

                </p>

            </div>

        </header>

        <div class="contenido-frente">

            <div class="columna-foto">

                <img
                    src="<?= eCarnet($rutaFoto) ?>"
                    alt="Fotografía del postulante"
                    class="foto-postulante"
                    decoding="async"
                    onerror="this.src='<?= URL_BASE ?>assets/img/sin_foto.png'">

                <div class="codigo-debajo-foto">

                    <?= eCarnet($codigoPostulante) ?>

                </div>

            </div>

            <div class="datos-postulante">

                <p class="tipo-carnet">
                    Postulante
                </p>

                <h2 class="nombre-postulante">

                    <?= eCarnet($nombreCompleto) ?>

                </h2>

                <div class="fila-dato">

                    <span class="etiqueta">
                        DNI:
                    </span>

                    <span class="valor">
                        <?= eCarnet($postulante["dni"]) ?>
                    </span>

                </div>

                <div class="fila-dato">

                    <span class="etiqueta">
                        Carrera:
                    </span>

                    <span class="valor">

                        <?= htmlspecialchars($postulante["carrera"]) ?>

                    </span>

                </div>

                <div class="zona-codigos">

                    <div
                        id="codigoQr"
                        aria-label="Código QR de verificación"
                    >
                        <span
                            id="mensajeQr"
                            class="codigo-error"
                            hidden
                        >
                            QR no disponible
                        </span>
                    </div>

                    <div class="contenedor-barra">

                        <svg
                            id="codigoBarras"
                            role="img"
                            aria-label="Código de barras generado desde el DNI"
                        ></svg>

                        <div
                            id="mensajeBarras"
                            class="codigo-error"
                            hidden
                        >
                            Código de barras no disponible
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

    <!-- ==================== REVERSO ==================== -->

    <section
        class="carnet carnet-reverso"
        style="--marca-agua: url('<?= eCarnet($rutaLogo) ?>');"
    >

        <header class="encabezado-reverso">

            <img
                src="<?= eCarnet($rutaLogo) ?>"
                alt="Logo"
                class="logo-institucion"
                onerror="this.style.visibility='hidden'">

            <div class="datos-institucion">

                <h2 class="titulo-reverso">

                    Información del Carnet

                </h2>

                <p class="subtitulo-reverso">

                    Documento personal e intransferible

                </p>

            </div>

        </header>

        <div class="contenido-reverso">

            <div class="fila-reverso">

                <span class="etiqueta">
                    Periodo de admisión
                </span>

                <span class="valor">
                    <?= eCarnet($periodo) ?>
                </span>

            </div>

            <div class="fila-reverso">

                <span class="etiqueta">
                    Fecha de registro
                </span>

                <span class="valor">
                    <?= eCarnet($fechaRegistro) ?>
                </span>

            </div>

            <div class="fila-reverso">

                <span class="etiqueta">
                    Estado
                </span>

                <span class="valor">

                    <span
                        class="estado <?= eCarnet($claseEstado) ?>">

                        <?= eCarnet($estado) ?>

                    </span>

                </span>

            </div>

            <div class="zona-firma">

                <div class="advertencia">

                    Este carnet identifica al titular únicamente durante
                    el proceso de admisión. En caso de pérdida, comuníquese
                    con la oficina de admisión de la institución.

                </div>

                <div class="firma-director">

                    <?php if ($rutaFirma !== "") { ?>

                        <img
                            src="<?= eCarnet($rutaFirma) ?>"
                            alt="Firma del director"
                            class="imagen-firma">

                    <?php } else { ?>

                        <div style="height:8mm"></div>

                    <?php } ?>

                    <div class="linea-firma">

                        <?php

                        $nombreDirector = trim(
                            (string) (
                                $configuracion["nombre_director"]
                                ?? ""
                            )
                        );

                        if (
                            $nombreDirector !== ""
                            &&
                            strcasecmp(
                                $nombreDirector,
                                "Director General"
                            ) !== 0
                        ) {
                            echo htmlspecialchars(
                                $nombreDirector
                            );

                            echo "<br>";
                        }

                        ?>

                        PRESIDENTE DE ADMISIÓN

                    </div>

                </div>

            </div>

        </div>

        <div class="pie-reverso">

            <?= htmlspecialchars(
                $configuracion["direccion"] ?? ""
            ) ?>

            <?php if (!empty($configuracion["pagina_web"])) { ?>

                ·

                <?= htmlspecialchars(
                    $configuracion["pagina_web"]
                ) ?>

            <?php } ?>

        </div>

    </section>

</div>

<!-- Librería QR -->

<script
    src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"
    defer>
</script>

<!-- Librería para código de barras CODE 128 -->
<script
    src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"
    defer>
</script>

<script>

window.addEventListener("load", function () {

    const contenedorQr =
        document.getElementById("codigoQr");

    const mensajeQr =
        document.getElementById("mensajeQr");

    const codigoBarras =
        document.getElementById("codigoBarras");

    const mensajeBarras =
        document.getElementById("mensajeBarras");

    const valorCodigoBarras =
        <?= json_encode(
            $valorCodigoBarras,
            JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        ) ?>;

    const urlVerificacion =
        <?= json_encode(
            $urlVerificacion,
            JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        ) ?>;
if (
        contenedorQr
        && typeof QRCode !== "undefined"
    ) {
        try {

            if (mensajeQr) {
                mensajeQr.hidden = true;
            }

            new QRCode(
                contenedorQr,
                {
                    text: urlVerificacion,
                    width: 128,
                    height: 128,
                    correctLevel:
                        QRCode.CorrectLevel.M
                }
            );

        } catch (error) {

            console.error(
                "No se pudo generar el QR:",
                error
            );

            if (mensajeQr) {
                mensajeQr.hidden = false;
            }
        }

    } else if (mensajeQr) {

        mensajeQr.hidden = false;
    }

    if (
        codigoBarras
        && valorCodigoBarras !== ""
        && typeof JsBarcode !== "undefined"
    ) {

        try {

            if (mensajeBarras) {
                mensajeBarras.hidden = true;
            }

            JsBarcode(
                codigoBarras,
                valorCodigoBarras,
                {
                    format: "CODE128",
                    displayValue: true,
                    text: valorCodigoBarras,
                    textPosition: "bottom",
                    textAlign: "center",
                    font: "Arial",
                    fontSize: 13,
                    fontOptions: "bold",
                    textMargin: 2,
                    height: 28,
                    width: 1.08,
                    margin: 0,
                    background: "#ffffff",
                    lineColor: "#0c2238"
                }
            );

        } catch (error) {

            console.error(
                "No se pudo generar el código de barras:",
                error
            );

            if (mensajeBarras) {
                mensajeBarras.hidden = false;
            }
        }

    } else if (mensajeBarras) {

        mensajeBarras.hidden = false;
    }

});

</script>

<?php if ($modoImpresion): ?>

<script>
window.addEventListener(
    "load",
    function () {
        setTimeout(
            function () {
                window.print();
            },
            800
        );
    }
);
</script>

<?php endif; ?>

</body>
</html>