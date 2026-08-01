<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/constancia_general.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

$configuracion = $pdo->query(
    "SELECT
        nombre_institucion,
        periodo_admision,
        nombre_director
     FROM configuracion
     ORDER BY id_configuracion
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);

$configuracion = $configuracion ?: [];

$resultados = $pdo->query(
    "SELECT
        p.codigo_postulante,
        p.dni,
        p.apellido_paterno,
        p.apellido_materno,
        p.nombres,
        c.codigo AS codigo_carrera,
        e.puntaje,
        e.resultado,
        p.estado_postulacion
     FROM examenes e
     INNER JOIN postulantes p
        ON p.id_postulante = e.id_postulante
     INNER JOIN carreras c
        ON c.id_carrera = p.id_carrera
     ORDER BY e.puntaje DESC"
)->fetchAll(PDO::FETCH_ASSOC);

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
        Constancia General de Resultados
    </title>

    <style>

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            color: #17253b;
        }

        .actions {
            max-width: 1050px;
            margin: 0 auto 16px;
            text-align: right;
        }

        button {
            padding: 9px 16px;
            border: 0;
            border-radius: 6px;
            background: #0969f2;
            color: #fff;
            cursor: pointer;
        }

        .document {
            max-width: 1050px;
            margin: auto;
        }

        header {
            padding-bottom: 18px;
            border-bottom: 2px solid #0b478d;
            text-align: center;
        }

        h1 {
            margin: 18px 0 5px;
            color: #0b478d;
        }

        table {
            width: 100%;
            margin-top: 25px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 9px;
            border: 1px solid #afbbc9;
            font-size: 12px;
            text-align: left;
        }

        th {
            background: #0b478d;
            color: #fff;
        }

        .signature {
            margin-top: 70px;
            text-align: right;
        }

        .signature span {
            display: inline-block;
            width: 280px;
            padding-top: 8px;
            border-top: 1px solid #222;
            text-align: center;
        }

        @media print {

            .actions {
                display: none;
            }

            body {
                padding: 0;
            }
        }

    </style>

</head>

<body>

<div class="actions">

    <button onclick="window.print()">
        Imprimir / Guardar PDF
    </button>

</div>

<section class="document">

    <header>

        <strong>
            <?= htmlspecialchars(
                $configuracion["nombre_institucion"]
                ??
                "IESTP Huancané"
            ) ?>
        </strong>

        <h1>
            CONSTANCIA GENERAL DE RESULTADOS
        </h1>

        <p>
            Proceso de Admisión
            <?= htmlspecialchars(
                $configuracion["periodo_admision"]
                ??
                date("Y")
            ) ?>
        </p>

    </header>

    <p>
        Se deja constancia de los resultados registrados
        durante el proceso de admisión institucional.
    </p>

    <table>

        <thead>

            <tr>

                <th>#</th>
                <th>Código</th>
                <th>DNI</th>
                <th>Postulante</th>
                <th>Carrera</th>
                <th>Puntaje</th>
                <th>Resultado</th>
                <th>Estado</th>

            </tr>

        </thead>

        <tbody>

        <?php foreach ($resultados as $indice => $fila): ?>

            <tr>

                <td><?= $indice + 1 ?></td>

                <td>
                    <?= htmlspecialchars($fila["codigo_postulante"]) ?>
                </td>

                <td>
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

                <td>
                    <?= htmlspecialchars($fila["codigo_carrera"]) ?>
                </td>

                <td>
                    <?= number_format((float) $fila["puntaje"], 2) ?>
                </td>

                <td>
                    <?= htmlspecialchars($fila["resultado"]) ?>
                </td>

                <td>
                    <?= htmlspecialchars($fila["estado_postulacion"]) ?>
                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

    <div class="signature">

        <span>

            <?php

            $nombreDirector = trim(
                (string) (
                    $configuracion["nombre_director"]
                    ??
                    ""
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
                echo "<strong>";
                echo htmlspecialchars(
                    $nombreDirector,
                    ENT_QUOTES,
                    "UTF-8"
                );
                echo "</strong><br>";
            }

            ?>

            Director General

        </span>

    </div>

</section>

</body>
</html>
