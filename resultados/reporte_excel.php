<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/reporte_excel.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

/*
|--------------------------------------------------------------------------
| Consultar los resultados
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        p.codigo_postulante,
        p.dni,
        p.apellido_paterno,
        p.apellido_materno,
        p.nombres,
        c.codigo AS codigo_carrera,
        c.nombre AS carrera,
        e.puntaje,
        e.resultado,
        p.estado_postulacion,
        e.fecha_examen,
        e.observaciones
    FROM examenes e
    INNER JOIN postulantes p
        ON e.id_postulante = p.id_postulante
    INNER JOIN carreras c
        ON p.id_carrera = c.id_carrera
    ORDER BY
        c.nombre ASC,
        e.puntaje DESC,
        p.apellido_paterno ASC,
        p.apellido_materno ASC
";

$resultados = $pdo
    ->query($sql)
    ->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Configurar la descarga
|--------------------------------------------------------------------------
*/

$nombreArchivo =
    "resultados_admision_" .
    date("Y-m-d_H-i-s") .
    ".xls";

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");

header(
    "Content-Disposition: attachment; filename=\"" .
    $nombreArchivo .
    "\""
);

header("Pragma: no-cache");
header("Expires: 0");

/*
|--------------------------------------------------------------------------
| Evitar problemas con tildes y caracteres especiales
|--------------------------------------------------------------------------
*/

echo "\xEF\xBB\xBF";

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>
        Reporte de Resultados
    </title>

    <style>

        body {
            font-family: Arial, Helvetica, sans-serif;
        }

        h1,
        h2,
        p {
            text-align: center;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th {
            background: #0d6efd;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
        }

        th,
        td {
            border: 1px solid #000000;
            padding: 7px;
        }

        .centrado {
            text-align: center;
        }

        .aprobado,
        .admitido {
            background: #d1e7dd;
            color: #0f5132;
            font-weight: bold;
        }

        .desaprobado,
        .no-admitido {
            background: #f8d7da;
            color: #842029;
            font-weight: bold;
        }

        .pendiente,
        .evaluado {
            background: #fff3cd;
            color: #664d03;
            font-weight: bold;
        }

    </style>

</head>

<body>

<h1>
    IESTP HUANCANÉ
</h1>

<h2>
    Reporte General de Resultados del Examen
</h2>

<p>
    Fecha de generación:
    <?= date("d/m/Y H:i:s") ?>
</p>

<table>

    <thead>

        <tr>

            <th>N.º</th>

            <th>Código</th>

            <th>DNI</th>

            <th>Apellido paterno</th>

            <th>Apellido materno</th>

            <th>Nombres</th>

            <th>Código carrera</th>

            <th>Carrera</th>

            <th>Puntaje</th>

            <th>Resultado</th>

            <th>Estado de admisión</th>

            <th>Fecha del examen</th>

            <th>Observaciones</th>

        </tr>

    </thead>

    <tbody>

    <?php if (!$resultados) { ?>

        <tr>

            <td
                colspan="13"
                class="centrado">

                No existen resultados registrados.

            </td>

        </tr>

    <?php } ?>

    <?php foreach ($resultados as $indice => $fila) { ?>

        <?php

        $claseResultado = match ($fila["resultado"]) {
            "APROBADO" => "aprobado",
            "DESAPROBADO" => "desaprobado",
            default => "pendiente"
        };

        $claseEstado = match ($fila["estado_postulacion"]) {
            "ADMITIDO" => "admitido",
            "NO ADMITIDO" => "no-admitido",
            "EVALUADO" => "evaluado",
            default => "pendiente"
        };

        ?>

        <tr>

            <td class="centrado">
                <?= $indice + 1 ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $fila["codigo_postulante"] ?? ""
                ) ?>
            </td>

            <td class="centrado">
                <?= htmlspecialchars($fila["dni"]) ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $fila["apellido_paterno"]
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $fila["apellido_materno"]
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars($fila["nombres"]) ?>
            </td>

            <td class="centrado">
                <?= htmlspecialchars(
                    $fila["codigo_carrera"]
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars($fila["carrera"]) ?>
            </td>

            <td class="centrado">
                <?= number_format(
                    (float) $fila["puntaje"],
                    2
                ) ?>
            </td>

            <td class="centrado <?= $claseResultado ?>">
                <?= htmlspecialchars($fila["resultado"]) ?>
            </td>

            <td class="centrado <?= $claseEstado ?>">
                <?= htmlspecialchars(
                    $fila["estado_postulacion"]
                ) ?>
            </td>

            <td class="centrado">

                <?= !empty($fila["fecha_examen"])
                    ? date(
                        "d/m/Y",
                        strtotime($fila["fecha_examen"])
                    )
                    : ""
                ?>

            </td>

            <td>
                <?= htmlspecialchars(
                    $fila["observaciones"] ?? ""
                ) ?>
            </td>

        </tr>

    <?php } ?>

    </tbody>

</table>

</body>

</html>