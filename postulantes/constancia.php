<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/constancia.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();

$pdo = Conexion::obtener();

$idPostulante = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idPostulante || $idPostulante <= 0) {

    $_SESSION["error"] =
        "El postulante seleccionado no es válido.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}

try {

    $stmt = $pdo->prepare(
        "SELECT
            p.id_postulante,
            p.codigo_postulante,
            p.dni,
            p.apellido_paterno,
            p.apellido_materno,
            p.nombres,
            p.fecha_registro,
            p.estado_postulacion,
            c.codigo AS codigo_carrera,
            c.nombre AS carrera
         FROM postulantes p
         INNER JOIN carreras c
            ON c.id_carrera = p.id_carrera
         WHERE p.id_postulante = ?
         LIMIT 1"
    );

    $stmt->execute([
        $idPostulante
    ]);

    $postulante = $stmt->fetch(
        PDO::FETCH_ASSOC
    );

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
         ORDER BY id_configuracion
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al generar la constancia: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] =
        "No fue posible generar la constancia.";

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

    $_SESSION["error"] =
        "El postulante no existe.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}

$configuracion = $configuracion ?: [
    "nombre_institucion" => "IESTP Huancané",
    "nombre_sistema" => "Sistema de Gestión de Admisión",
    "direccion" => "Jr. Lima N.° 115 - Huancané, Puno - Perú",
    "telefono" => "051 - 567890",
    "correo" => "admision@iestphuancane.edu.pe",
    "pagina_web" => "www.iestphuancane.edu.pe",
    "logo" => "assets/img/logo.png",
    "nombre_director" => "Director General",
    "firma_director" => "",
    "periodo_admision" => date("Y")
];

$nombreCompleto = trim(
    $postulante["apellido_paterno"]
    .
    " "
    .
    $postulante["apellido_materno"]
    .
    ", "
    .
    $postulante["nombres"]
);

$codigoPostulante =
    $postulante["codigo_postulante"]
    ?: (
        "ADM-"
        .
        date("Y")
        .
        "-"
        .
        str_pad(
            (string) $postulante["id_postulante"],
            6,
            "0",
            STR_PAD_LEFT
        )
    );

$periodo =
    $configuracion["periodo_admision"]
    ?: date("Y");

$fechaRegistro = !empty(
    $postulante["fecha_registro"]
)
    ? date(
        "d/m/Y",
        strtotime(
            $postulante["fecha_registro"]
        )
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

$claseEstado = match ($estado) {
    "ADMITIDO" => "estado-admitido",
    "NO ADMITIDO" => "estado-no-admitido",
    "EVALUADO" => "estado-evaluado",
    default => "estado-registrado"
};

$rutaLogo =
    URL_BASE
    .
    "assets/img/logo.png";

if (!empty($configuracion["logo"])) {

    $logoRelativo = ltrim(
        str_replace(
            "\\",
            "/",
            (string) $configuracion["logo"]
        ),
        "/"
    );

    $logoFisico =
        __DIR__
        .
        "/../"
        .
        $logoRelativo;

    if (is_file($logoFisico)) {

        $rutaLogo =
            URL_BASE
            .
            $logoRelativo;
    }
}

$rutaFirmaDirector = "";

if (!empty($configuracion["firma_director"])) {

    $firmaRelativa = ltrim(
        str_replace(
            "\\",
            "/",
            (string) $configuracion["firma_director"]
        ),
        "/"
    );

    $firmaFisica =
        __DIR__
        .
        "/../"
        .
        $firmaRelativa;

    if (is_file($firmaFisica)) {

        $rutaFirmaDirector =
            URL_BASE
            .
            $firmaRelativa;
    }
}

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
        content="width=device-width, initial-scale=1"
    >

    <title>
        Constancia <?= htmlspecialchars($codigoPostulante) ?>
    </title>

    <style>

        :root {
            --azul: #063f86;
            --azul-oscuro: #052e67;
            --azul-claro: #eaf3fb;
            --verde: #15933e;
            --rojo: #d62d3a;
            --amarillo: #e4a414;
            --gris: #3f4b59;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #e8e8e8;
            font-family: Arial, Helvetica, sans-serif;
            color: #102038;
        }

        .acciones {
            width: 210mm;
            margin: 18px auto 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .acciones a,
        .acciones button {
            border: 0;
            border-radius: 8px;
            padding: 10px 18px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
        }

        .btn-volver {
            background: #6c757d;
            color: #fff;
        }

        .btn-imprimir {
            background: var(--azul);
            color: #fff;
        }

        .hoja {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 30px;
            padding: 10mm 10mm 9mm;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 8px 28px rgba(0, 0, 0, .18);
        }

        .encabezado {
            display: grid;
            grid-template-columns: 32mm 1fr 32mm;
            align-items: center;
            min-height: 39mm;
        }

        .logo {
            width: 28mm;
            height: 28mm;
            object-fit: contain;
            justify-self: center;
        }

        .institucion {
            text-align: center;
        }

        .institucion h1 {
            margin: 0;
            color: var(--azul-oscuro);
            font-size: 9mm;
            line-height: 1;
            letter-spacing: .3mm;
        }

        .institucion h2 {
            margin: 2.2mm 0 0;
            color: var(--azul-oscuro);
            font-size: 3.8mm;
            line-height: 1.2;
        }

        .institucion .lema {
            margin: 1.8mm 0 0;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 3.6mm;
            font-style: italic;
            color: #152e5d;
        }

        .institucion .sistema {
            margin: 2.3mm auto 0;
            font-size: 3.6mm;
            font-weight: 700;
            color: var(--azul-oscuro);
        }

        .linea-principal {
            height: .9mm;
            margin: 1.8mm 0 7mm;
            background: var(--azul);
            box-shadow: 0 1.3mm 0 rgba(6, 63, 134, .2);
        }

        .titulo {
            text-align: center;
        }

        .titulo h3 {
            margin: 0;
            color: var(--azul-oscuro);
            font-size: 8.5mm;
            line-height: 1.05;
            letter-spacing: .25mm;
        }

        .titulo p {
            margin: 2.3mm 0 0;
            color: var(--azul);
            font-size: 4.8mm;
            font-weight: 800;
        }

        .adorno {
            width: 65mm;
            height: .3mm;
            margin: 3.5mm auto 5mm;
            background: linear-gradient(
                to right,
                transparent,
                var(--azul),
                transparent
            );
        }

        .declaracion {
            margin: 0 5mm 5mm;
            padding: 4.3mm 6mm;
            border: .4mm solid var(--azul);
            border-radius: 3mm;
            font-size: 3.7mm;
            line-height: 1.65;
            text-align: center;
        }

        .declaracion strong {
            color: #07152b;
        }

        .tabla {
            width: calc(100% - 10mm);
            margin: 0 5mm;
            border-collapse: collapse;
            table-layout: fixed;
            border: .45mm solid var(--azul);
            border-radius: 2mm;
            overflow: hidden;
        }

        .tabla th,
        .tabla td {
            height: 13.4mm;
            padding: 2.2mm 3mm;
            border-bottom: .3mm solid var(--azul);
            vertical-align: middle;
        }

        .tabla tr:last-child th,
        .tabla tr:last-child td {
            border-bottom: 0;
        }

        .tabla th {
            width: 42%;
            background: linear-gradient(
                90deg,
                var(--azul-oscuro),
                var(--azul)
            );
            color: #fff;
            font-size: 3.5mm;
            text-align: left;
            text-transform: uppercase;
        }

        .tabla td {
            width: 58%;
            color: #111c2e;
            font-size: 3.8mm;
            text-align: center;
            border-left: .3mm solid var(--azul);
        }

        .estado {
            display: inline-flex;
            min-width: 43mm;
            align-items: center;
            justify-content: center;
            padding: 2mm 5mm;
            border-radius: 2mm;
            color: #fff;
            font-size: 4mm;
            font-weight: 800;
        }

        .estado::before {
            content: "✓";
            display: inline-grid;
            width: 6mm;
            height: 6mm;
            margin-right: 2mm;
            place-items: center;
            border-radius: 50%;
            background: #fff;
            color: currentColor;
            font-size: 4mm;
        }

        .estado-admitido {
            background: var(--verde);
        }

        .estado-no-admitido {
            background: var(--rojo);
        }

        .estado-evaluado {
            background: var(--amarillo);
        }

        .estado-registrado {
            background: var(--azul);
        }

        .texto-final {
            margin: 7mm 12mm 3.5mm;
            font-size: 3.4mm;
            text-align: center;
        }

        .firmas {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 19mm;
            margin: 3mm 10mm 0;
        }

        .firma {
            min-height: 39mm;
            text-align: center;
        }

        .firma-imagen {
            display: block;
            width: 38mm;
            height: 18mm;
            margin: 0 auto -2mm;
            object-fit: contain;
        }

        .espacio-firma {
            height: 18mm;
        }

        .linea-firma {
            border-top: .35mm solid #18345d;
            padding-top: 2mm;
        }

        .firma strong {
            display: block;
            font-size: 3.6mm;
        }

        .firma span {
            display: block;
            margin-top: 1mm;
            color: var(--gris);
            font-size: 3mm;
        }

        .contacto {
            display: grid;
            grid-template-columns: 1.4fr .85fr 1.25fr 1.35fr;
            gap: 3mm;
            margin: 4mm 0 0;
            padding: 3mm 4mm;
            border: .35mm solid var(--azul);
            border-radius: 2mm;
            font-size: 2.65mm;
            line-height: 1.3;
        }

        .contacto strong {
            display: block;
            color: var(--azul-oscuro);
            margin-bottom: .5mm;
        }

        .pie {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            min-height: 17mm;
            display: grid;
            grid-template-columns: 1fr 1fr 1.5fr .75fr;
            align-items: center;
            gap: 2mm;
            padding: 3mm 10mm;
            background: linear-gradient(
                90deg,
                var(--azul-oscuro),
                var(--azul)
            );
            color: #fff;
            font-size: 2.8mm;
        }

        .pie div {
            padding: 0 2mm;
            border-right: .25mm solid rgba(255,255,255,.45);
        }

        .pie div:last-child {
            border-right: 0;
            text-align: right;
        }

        @media print {

            @page {
                size: A4;
                margin: 0;
            }

            html,
            body {
                background: #fff;
            }

            .acciones {
                display: none !important;
            }

            .hoja {
                margin: 0;
                box-shadow: none;
                page-break-after: avoid;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }

    </style>

</head>

<body>

    <div class="acciones">

        <a
            class="btn-volver"
            href="<?= URL_BASE ?>postulantes/detalle.php?id=<?= (int) $idPostulante ?>"
        >
            ← Volver
        </a>

        <button
            type="button"
            class="btn-imprimir"
            onclick="window.print()"
        >
            Imprimir / Guardar PDF
        </button>

    </div>

    <main class="hoja">

        <header class="encabezado">

            <img
                class="logo"
                src="<?= htmlspecialchars($rutaLogo) ?>"
                alt="Logo institucional"
                onerror="this.style.visibility='hidden'"
            >

            <section class="institucion">

                <h1>
                    IESTP HUANCANÉ
                </h1>

                <h2>
                    INSTITUTO DE EDUCACIÓN SUPERIOR
                    TECNOLÓGICO PÚBLICO HUANCANÉ
                </h2>

                <p class="lema">
                    Formando Profesionales Técnicos Competentes
                </p>

                <p class="sistema">
                    <?= htmlspecialchars(
                        $configuracion["nombre_sistema"]
                        ?? "Sistema de Gestión de Admisión"
                    ) ?>
                </p>

            </section>

            <div></div>

        </header>

        <div class="linea-principal"></div>

        <section class="titulo">

            <h3>
                CONSTANCIA DE INSCRIPCIÓN
            </h3>

            <p>
                PROCESO DE ADMISIÓN
                <?= htmlspecialchars($periodo) ?>
            </p>

            <div class="adorno"></div>

        </section>

        <section class="declaracion">

            Se deja constancia que el(la) postulante

            <strong>
                <?= htmlspecialchars($nombreCompleto) ?>
            </strong>,

            identificado(a) con

            <strong>
                DNI N.° <?= htmlspecialchars($postulante["dni"]) ?>
            </strong>,

            se encuentra debidamente inscrito(a) en el
            Proceso de Admisión <?= htmlspecialchars($periodo) ?>
            del Instituto de Educación Superior
            Tecnológico Público Huancané.

        </section>

        <table class="tabla">

            <tr>
                <th>Código del postulante</th>
                <td>
                    <?= htmlspecialchars($codigoPostulante) ?>
                </td>
            </tr>

            <tr>
                <th>DNI</th>
                <td>
                    <?= htmlspecialchars($postulante["dni"]) ?>
                </td>
            </tr>

            <tr>
                <th>Apellidos y nombres</th>
                <td>
                    <?= htmlspecialchars($nombreCompleto) ?>
                </td>
            </tr>

            <tr>
                <th>Programa de estudios</th>
                <td>
                    <?= htmlspecialchars(
                        $postulante["codigo_carrera"]
                        .
                        " - "
                        .
                        $postulante["carrera"]
                    ) ?>
                </td>
            </tr>

            <tr>
                <th>Fecha de inscripción</th>
                <td>
                    <?= htmlspecialchars($fechaRegistro) ?>
                </td>
            </tr>

            <tr>
                <th>Estado de postulación</th>
                <td>
                    <span class="estado <?= $claseEstado ?>">
                        <?= htmlspecialchars($estado) ?>
                    </span>
                </td>
            </tr>

        </table>

        <p class="texto-final">
            Se expide la presente constancia para los fines que
            el interesado estime convenientes.
        </p>

        <section class="firmas">

            <div class="firma">

                <?php if ($rutaFirmaDirector !== ""): ?>

                    <img
                        src="<?= htmlspecialchars($rutaFirmaDirector) ?>"
                        alt="Firma del Director"
                        class="firma-imagen"
                    >

                <?php else: ?>

                    <div class="espacio-firma"></div>

                <?php endif; ?>

                <div class="linea-firma">

                    <strong>
                        <?= htmlspecialchars(
                            $configuracion["nombre_director"]
                            ?? "Director General"
                        ) ?>
                    </strong>

                    <span>
                        Director General · IESTP Huancané
                    </span>

                </div>

            </div>

            <div class="firma">

                <div class="espacio-firma"></div>

                <div class="linea-firma">

                    <strong>
                        Presidente de Admisión
                    </strong>

                    <span>
                        IESTP Huancané
                    </span>

                </div>

            </div>

        </section>

        <section class="contacto">

            <div>
                <strong>Dirección</strong>
                <?= htmlspecialchars(
                    $configuracion["direccion"]
                    ?? "Huancané - Puno - Perú"
                ) ?>
            </div>

            <div>
                <strong>Teléfono</strong>
                <?= htmlspecialchars(
                    $configuracion["telefono"]
                    ?: "Sin registrar"
                ) ?>
            </div>

            <div>
                <strong>Web</strong>
                <?= htmlspecialchars(
                    $configuracion["pagina_web"]
                    ?: "Sin registrar"
                ) ?>
            </div>

            <div>
                <strong>Correo</strong>
                <?= htmlspecialchars(
                    $configuracion["correo"]
                    ?: "Sin registrar"
                ) ?>
            </div>

        </section>

        <footer class="pie">

            <div>
                <strong>Fecha de emisión:</strong><br>
                <?= date("d/m/Y") ?>
            </div>

            <div>
                <strong>Hora de emisión:</strong><br>
                <?= date("H:i:s") ?>
            </div>

            <div>
                Documento generado automáticamente por el
                Sistema de Gestión de Admisión
            </div>

            <div>
                Pág. 1 de 1
            </div>

        </footer>

    </main>

<?php if ($modoImpresion): ?>

<script>
window.addEventListener(
    "load",
    function () {
        setTimeout(
            function () {
                window.print();
            },
            500
        );
    }
);
</script>

<?php endif; ?>

</body>
</html>