<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: pagos/comprobante.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";

verificarSesion();

$pdo = Conexion::obtener();

$idPago = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idPago) {
    exit("El pago no es válido.");
}

$stmt = $pdo->prepare(
    "SELECT
        pa.*,
        p.dni,
        p.codigo_postulante,
        p.apellido_paterno,
        p.apellido_materno,
        p.nombres,
        c.codigo AS codigo_carrera,
        c.nombre AS carrera
     FROM pagos pa
     INNER JOIN postulantes p
        ON p.id_postulante = pa.id_postulante
     INNER JOIN carreras c
        ON c.id_carrera = p.id_carrera
     WHERE pa.id_pago = ?
     LIMIT 1"
);

$stmt->execute([
    $idPago
]);

$pago = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pago) {
    exit("El pago no existe.");
}

$nombre = trim(
    $pago["apellido_paterno"]
    .
    " "
    .
    $pago["apellido_materno"]
    .
    ", "
    .
    $pago["nombres"]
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

    <title>
        Comprobante <?= htmlspecialchars($pago["codigo_recibo"]) ?>
    </title>

    <style>

        body {
            margin: 0;
            padding: 25px;
            background: #eef2f7;
            font-family: Arial, sans-serif;
            color: #14213d;
        }

        .acciones {
            max-width: 760px;
            margin: 0 auto 15px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-link {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            padding: 0 14px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            color: #1e3a5f;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            background: #fff;
        }

        .acciones button {
            padding: 10px 18px;
            border: 0;
            border-radius: 6px;
            background: #0d5bd7;
            color: white;
            cursor: pointer;
        }

        .recibo {
            max-width: 760px;
            margin: auto;
            padding: 35px;
            background: white;
            border: 2px solid #0b478d;
            border-radius: 12px;
        }

        h1 {
            margin: 0;
            color: #063b78;
            text-align: center;
        }

        .subtitulo {
            text-align: center;
            margin: 8px 0 30px;
        }

        .codigo {
            padding: 12px;
            background: #e9f2ff;
            border-radius: 8px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #d6dde8;
            text-align: left;
        }

        th {
            width: 38%;
            color: #063b78;
        }

        .monto {
            margin-top: 25px;
            padding: 18px;
            background: #daf5e2;
            color: #0c6b2a;
            text-align: center;
            font-size: 28px;
            font-weight: bold;
        }

        .firma {
            margin-top: 65px;
            text-align: center;
        }

        .firma span {
            display: inline-block;
            width: 270px;
            padding-top: 8px;
            border-top: 1px solid #222;
        }

        @media print {

            body {
                padding: 0;
                background: white;
            }

            .acciones {
                display: none;
            }

            .recibo {
                border: 0;
            }
        }

    </style>

</head>

<body>

    <div class="acciones">

        <a
            href="<?= URL_BASE ?>pagos/estado.php"
            class="btn-link"
        >
            ← Estado de pagos
        </a>

        <a
            href="<?= URL_BASE ?>pagos/estado.php"
            class="btn-link"
        >
            ← Estado de Pagos
        </a>

        <button onclick="window.print()">
            Imprimir / Guardar PDF
        </button>

    </div>

    <section class="recibo">

        <h1>
            IESTP HUANCANÉ
        </h1>

        <p class="subtitulo">
            Comprobante de pago por derecho de admisión
        </p>

        <div class="codigo">
            <?= htmlspecialchars($pago["codigo_recibo"]) ?>
        </div>

        <table>

            <tr>
                <th>Postulante</th>
                <td><?= htmlspecialchars($nombre) ?></td>
            </tr>

            <tr>
                <th>DNI</th>
                <td><?= htmlspecialchars($pago["dni"]) ?></td>
            </tr>

            <tr>
                <th>Código</th>
                <td><?= htmlspecialchars($pago["codigo_postulante"]) ?></td>
            </tr>

            <tr>
                <th>Carrera</th>
                <td>
                    <?= htmlspecialchars(
                        $pago["codigo_carrera"]
                        .
                        " - "
                        .
                        $pago["carrera"]
                    ) ?>
                </td>
            </tr>

            <tr>
                <th>Método</th>
                <td><?= htmlspecialchars($pago["metodo_pago"]) ?></td>
            </tr>

            <tr>
                <th>Número de operación</th>
                <td><?= htmlspecialchars($pago["numero_operacion"] ?: "-") ?></td>
            </tr>

            <tr>
                <th>Fecha</th>
                <td><?= date("d/m/Y H:i", strtotime($pago["fecha_pago"])) ?></td>
            </tr>

            <tr>
                <th>Estado</th>
                <td><?= htmlspecialchars($pago["estado"]) ?></td>
            </tr>

        </table>

        <div class="monto">
            S/ <?= number_format((float) $pago["monto"], 2) ?>
        </div>

        <div class="firma">
            <span>Responsable de Admisión</span>
        </div>

    </section>

</body>
</html>
