<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carnets/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";

verificarSesion();

$pdo = Conexion::obtener();

$sql = "
SELECT
    p.id_postulante,
    p.codigo_postulante,
    p.dni,
    CONCAT(
        p.apellido_paterno,' ',
        p.apellido_materno,', ',
        p.nombres
    ) AS postulante,
    c.nombre AS carrera,
    p.estado_postulacion
FROM postulantes p
INNER JOIN carreras c
ON p.id_carrera = c.id_carrera
ORDER BY postulante
";

$postulantes = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

include "../includes/header.php";
?>

<div class="container mt-4">

<h2>Carnets de Postulantes</h2>

<table class="table table-bordered table-hover">

<thead class="table-dark">

<tr>

<th>Código</th>
<th>DNI</th>
<th>Postulante</th>
<th>Carrera</th>
<th>Estado</th>
<th>Acción</th>

</tr>

</thead>

<tbody>

<?php foreach($postulantes as $p){ ?>

<tr>

<td><?= $p["codigo_postulante"] ?></td>

<td><?= $p["dni"] ?></td>

<td><?= $p["postulante"] ?></td>

<td><?= $p["carrera"] ?></td>

<td><?= $p["estado_postulacion"] ?></td>

<td>

<a
class="btn btn-primary btn-sm"
href="ver.php?id=<?= $p["id_postulante"] ?>">

Ver Carnet

</a>

</td>

</tr>

<?php } ?>

</tbody>

</table>

</div>

<?php include "../includes/footer.php"; ?>