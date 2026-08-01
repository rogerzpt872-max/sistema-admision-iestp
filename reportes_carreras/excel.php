<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_carreras/excel.php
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

} catch (Throwable $error) {

    error_log(
        "Excel por carrera: "
        .
        $error->getMessage()
    );

    exit(
        "No fue posible generar el reporte."
    );
}

$codigoSeguro = preg_replace(
    '/[^A-Za-z0-9_-]/',
    '_',
    $carrera["codigo"]
);

$nombreArchivo =
    "ranking_"
    .
    $codigoSeguro
    .
    "_"
    .
    date("Y-m-d_H-i-s")
    .
    ".xls";

header(
    "Content-Type: application/vnd.ms-excel; charset=UTF-8"
);

header(
    "Content-Disposition: attachment; filename=\""
    .
    $nombreArchivo
    .
    "\""
);

header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF";

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>
        Ranking <?= htmlspecialchars($carrera["codigo"]) ?>
    </title>

    <style>

        body {
            font-family: Arial, sans-serif;
        }

        h1,
        h2,
        p {
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 7px;
            border: 1px solid #000;
        }

        th {
            background: #0b478d;
            color: #fff;
            text-align: center;
        }

        .center {
            text-align: center;
        }

        .approved {
            background: #dff3e4;
            color: #0b6b2c;
        }

        .failed {
            background: #f8dddd;
            color: #a31925;
        }

    </style>

</head>

<body>

<h1>
    IESTP HUANCANÉ
</h1>

<h2>
    Ranking de Resultados por Carrera
</h2>

<p>
    <?= htmlspecialchars($carrera["codigo"]) ?>
    -
    <?= htmlspecialchars($carrera["nombre"]) ?>
</p>

<p>
    Generado:
    <?= date("d/m/Y H:i:s") ?>
</p>

<table>

    <thead>

        <tr>

            <th>Puesto</th>
            <th>Código postulante</th>
            <th>DNI</th>
            <th>Apellido paterno</th>
            <th>Apellido materno</th>
            <th>Nombres</th>
            <th>Puntaje</th>
            <th>Resultado</th>
            <th>Estado</th>
            <th>Fecha examen</th>

        </tr>

    </thead>

    <tbody>

    <?php foreach ($filas as $fila): ?>

        <tr>

            <td class="center">
                <?= (int) $fila["puesto"] ?>
            </td>

            <td>
                <?= htmlspecialchars($fila["codigo_postulante"]) ?>
            </td>

            <td>
                <?= htmlspecialchars($fila["dni"]) ?>
            </td>

            <td>
                <?= htmlspecialchars($fila["apellido_paterno"]) ?>
            </td>

            <td>
                <?= htmlspecialchars($fila["apellido_materno"]) ?>
            </td>

            <td>
                <?= htmlspecialchars($fila["nombres"]) ?>
            </td>

            <td class="center">
                <?= number_format(
                    (float) $fila["puntaje"],
                    2
                ) ?>
            </td>

            <td
                class="<?= $fila["resultado"] === "APROBADO"
                    ? "approved"
                    : "failed"
                ?>"
            >
                <?= htmlspecialchars($fila["resultado"]) ?>
            </td>

            <td>
                <?= htmlspecialchars($fila["estado_postulacion"]) ?>
            </td>

            <td>
                <?= !empty($fila["fecha_examen"])
                    ? date(
                        "d/m/Y",
                        strtotime($fila["fecha_examen"])
                    )
                    : "-"
                ?>
            </td>

        </tr>

    <?php endforeach; ?>

    <?php if (!$filas): ?>

        <tr>

            <td
                colspan="10"
                class="center"
            >
                No existen resultados para esta carrera.
            </td>

        </tr>

    <?php endif; ?>

    </tbody>

</table>

</body>
</html>
