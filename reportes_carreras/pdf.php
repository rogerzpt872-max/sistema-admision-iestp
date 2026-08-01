<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_carreras/pdf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/funciones.php";

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

$idCarrera = filter_input(
    INPUT_GET,
    "id_carrera",
    FILTER_VALIDATE_INT
);

if (!$idCarrera || $idCarrera <= 0) {
    exit("La carrera seleccionada no es válida.");
}

try {

    $datos = obtenerReporteCarrera(
        $pdo,
        $idCarrera
    );

    $carrera = $datos["carrera"];
    $filas = $datos["filas"];

    $configuracion = $pdo->query(
        "SELECT
            nombre_institucion,
            periodo_admision,
            nombre_director,
            logo
         FROM configuracion
         ORDER BY id_configuracion
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    $configuracion = $configuracion ?: [];

} catch (Throwable $error) {

    error_log(
        "PDF por carrera: "
        .
        $error->getMessage()
    );

    exit(
        "No fue posible generar el reporte."
    );
}

$periodo =
    $configuracion["periodo_admision"]
    ??
    date("Y");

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
        Ranking <?= htmlspecialchars($carrera["codigo"]) ?>
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 12px;
            background: #e8ebef;
            font-family: Arial, Helvetica, sans-serif;
            color: #17243a;
        }

        .actions {
            width: 210mm;
            margin: 0 auto 10px;
            text-align: right;
        }

        .actions button,
        .actions a {
            display: inline-flex;
            min-height: 36px;
            align-items: center;
            padding: 0 13px;
            border: 0;
            border-radius: 6px;
            background: #0d5bd7;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
        }

        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: auto;
            padding: 7mm 8mm 10mm;
            background: #fff;
            box-shadow: 0 5px 20px rgba(0, 0, 0, .16);
        }

        .header {
            display: grid;
            grid-template-columns: 22mm 1fr 22mm;
            align-items: center;
            min-height: 24mm;
            border-bottom: .7mm solid #0b478d;
        }

        .header img {
            width: 19mm;
            height: 19mm;
            object-fit: contain;
        }

        .header-text {
            text-align: center;
        }

        .header-text h1 {
            margin: 0;
            color: #0b478d;
            font-size: 5mm;
        }

        .header-text h2 {
            margin: 1mm 0 0;
            font-size: 3.2mm;
        }

        .header-text p {
            margin: .8mm 0 0;
            font-size: 2.7mm;
        }

        .report-title {
            margin: 3mm 0 2.5mm;
            text-align: center;
        }

        .report-title h3 {
            margin: 0;
            color: #0b478d;
            font-size: 4.2mm;
        }

        .report-title p {
            margin: .8mm 0 0;
            font-size: 2.8mm;
            font-weight: 700;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5mm;
            margin-bottom: 2.5mm;
        }

        .summary div {
            padding: 1.3mm;
            border: .2mm solid #cbd5e1;
            border-radius: 1mm;
            text-align: center;
        }

        .summary span {
            display: block;
            font-size: 2.2mm;
        }

        .summary strong {
            display: block;
            margin-top: .5mm;
            font-size: 3mm;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: .18mm solid #9aa7b7;
            padding: .8mm .9mm;
            font-size: 2.2mm;
            line-height: 1.12;
            vertical-align: middle;
        }

        th {
            background: #0b478d;
            color: #fff;
            text-align: center;
            font-size: 2.15mm;
        }

        tbody tr {
            height: 5.15mm;
            break-inside: avoid;
        }

        .center {
            text-align: center;
        }

        .position {
            width: 9mm;
        }

        .dni {
            width: 20mm;
        }

        .name {
            width: 63mm;
        }

        .score {
            width: 18mm;
        }

        .result {
            width: 25mm;
        }

        .status {
            width: 28mm;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            margin-top: 3mm;
            padding-top: 1.5mm;
            border-top: .25mm solid #0b478d;
            font-size: 2.2mm;
        }

        @media print {

            @page {
                size: A4 portrait;
                margin: 5mm;
            }

            body {
                padding: 0;
                background: #fff;
            }

            .actions {
                display: none;
            }

            .sheet {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            thead {
                display: table-header-group;
            }

            .header {
                min-height: 21mm;
            }

            .report-title {
                margin: 2mm 0;
            }

            .summary {
                margin-bottom: 2mm;
            }
        }

    </style>

</head>

<body>

<div class="actions">

    <a href="<?= URL_BASE ?>reportes_carreras/index.php">
        Volver
    </a>

    <button onclick="window.print()">
        Imprimir / Guardar PDF
    </button>

</div>

<section class="sheet">

    <header class="header">

        <img
            src="<?= htmlspecialchars($rutaLogo) ?>"
            alt="Logo"
        >

        <div class="header-text">

            <h1>
                <?= htmlspecialchars(
                    $configuracion["nombre_institucion"]
                    ??
                    "IESTP HUANCANÉ"
                ) ?>
            </h1>

            <h2>
                RANKING DE RESULTADOS POR CARRERA
            </h2>

            <p>
                Proceso de Admisión
                <?= htmlspecialchars((string) $periodo) ?>
            </p>

        </div>

        <div></div>

    </header>

    <div class="report-title">

        <h3>
            <?= htmlspecialchars($carrera["codigo"]) ?>
            -
            <?= htmlspecialchars($carrera["nombre"]) ?>
        </h3>

        <p>
            Ordenado por puntaje de mayor a menor
        </p>

    </div>

    <div class="summary">

        <div>
            <span>Postulantes</span>
            <strong><?= count($filas) ?></strong>
        </div>

        <div>
            <span>Vacantes</span>
            <strong><?= (int) $carrera["vacantes"] ?></strong>
        </div>

        <div>
            <span>Fecha</span>
            <strong><?= date("d/m/Y") ?></strong>
        </div>

        <div>
            <span>Hora</span>
            <strong><?= date("H:i") ?></strong>
        </div>

    </div>

    <table>

        <thead>

            <tr>

                <th class="position">Puesto</th>
                <th class="dni">DNI</th>
                <th class="name">Apellidos y nombres</th>
                <th class="score">Puntaje</th>
                <th class="result">Resultado</th>
                <th class="status">Estado</th>

            </tr>

        </thead>

        <tbody>

        <?php foreach ($filas as $fila): ?>

            <tr>

                <td class="center">
                    <?= (int) $fila["puesto"] ?>°
                </td>

                <td class="center">
                    <?= htmlspecialchars($fila["dni"]) ?>
                </td>

                <td>
                    <?= htmlspecialchars(
                        trim(
                            $fila["apellido_paterno"]
                            .
                            " "
                            .
                            $fila["apellido_materno"]
                            .
                            ", "
                            .
                            $fila["nombres"]
                        )
                    ) ?>
                </td>

                <td class="center">
                    <?= number_format(
                        (float) $fila["puntaje"],
                        2
                    ) ?>
                </td>

                <td class="center">
                    <?= htmlspecialchars($fila["resultado"]) ?>
                </td>

                <td class="center">
                    <?= htmlspecialchars($fila["estado_postulacion"]) ?>
                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (!$filas): ?>

            <tr>

                <td
                    colspan="6"
                    class="center"
                >
                    No existen resultados para esta carrera.
                </td>

            </tr>

        <?php endif; ?>

        </tbody>

    </table>

    <footer class="footer">

        <span>
            Generado por:
            <?= htmlspecialchars(
                $_SESSION["nombre"]
                ??
                $_SESSION["nombre_completo"]
                ??
                "Usuario"
            ) ?>
        </span>

        <span>
            Página impresa automáticamente
        </span>

    </footer>

</section>

</body>
</html>
