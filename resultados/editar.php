<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/editar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once "../config/auth.php";
require_once "../config/conexion.php";
require_once "../config/permisos.php";

verificarSesion();
administradorDocente();

if(!isset($_GET["id"]))
{
    header("Location:listar.php");
    exit();
}

$id=intval($_GET["id"]);

$pdo=Conexion::obtener();

$sql="

SELECT

e.*,

p.codigo_postulante,

p.dni,

p.apellido_paterno,

p.apellido_materno,

p.nombres,

c.nombre carrera

FROM examenes e

INNER JOIN postulantes p

ON e.id_postulante=p.id_postulante

INNER JOIN carreras c

ON p.id_carrera=c.id_carrera

WHERE e.id_examen=?

LIMIT 1

";

$stmt=$pdo->prepare($sql);

$stmt->execute([$id]);

$datos=$stmt->fetch(PDO::FETCH_ASSOC);

if(!$datos)
{
    $_SESSION["error"]="Resultado no encontrado.";

    header("Location:listar.php");

    exit();
}

include "../includes/header.php";

?>

<div class="container">

<div class="card shadow">

<div class="card-header bg-warning text-dark">

<h4>

<i class="fa-solid fa-pen"></i>

Editar Resultado del Examen

</h4>

</div>

<div class="card-body">

<form

action="actualizar.php"

method="POST">

<input

type="hidden"

name="id_examen"

value="<?= $datos["id_examen"] ?>">

<input

type="hidden"

name="id_postulante"

value="<?= $datos["id_postulante"] ?>">

<div class="row">

<div class="col-md-4 mb-3">

<label>

Código

</label>

<input

type="text"

class="form-control"

value="<?= $datos["codigo_postulante"] ?>"

readonly>

</div>

<div class="col-md-4 mb-3">

<label>

DNI

</label>

<input

type="text"

class="form-control"

value="<?= $datos["dni"] ?>"

readonly>

</div>

<div class="col-md-4 mb-3">

<label>

Carrera

</label>

<input

type="text"

class="form-control"

value="<?= $datos["carrera"] ?>"

readonly>

</div>

</div>

<div class="mb-3">

<label>

Postulante

</label>

<input

type="text"

class="form-control"

value="<?=

$datos["apellido_paterno"]." ".

$datos["apellido_materno"]." ".

$datos["nombres"]

?>"

readonly>

</div>

<hr>

<div class="row">

<div class="col-md-4 mb-3">

<label>

Puntaje

</label>

<input

type="number"

name="puntaje"

id="puntaje"

class="form-control"

step="0.01"

min="0"

max="100"

value="<?= $datos["puntaje"] ?>"

required>

</div>

<div class="col-md-4 mb-3">

<label>

Resultado

</label>

<input

type="text"

name="resultado"

id="resultado"

class="form-control"

value="<?= $datos["resultado"] ?>"

readonly>

</div>

<div class="col-md-4 mb-3">

<label>

Fecha

</label>

<input

type="date"

name="fecha_examen"

class="form-control"

value="<?= $datos["fecha_examen"] ?>"

required>

</div>

</div>

<div class="mb-3">

<label>

Observaciones

</label>

<textarea

name="observaciones"

class="form-control"

rows="4"><?= $datos["observaciones"] ?></textarea>

</div>

<hr>

<div class="text-end">

<a

href="listar.php"

class="btn btn-secondary">

Cancelar

</a>

<button

class="btn btn-warning">

Actualizar Resultado

</button>

</div>

</form>

</div>

</div>

</div>

<script>

const puntaje=document.getElementById("puntaje");

const resultado=document.getElementById("resultado");

puntaje.addEventListener("keyup",calcular);

puntaje.addEventListener("change",calcular);

function calcular(){

let nota=parseFloat(puntaje.value);

if(isNaN(nota))
{

resultado.value="PENDIENTE";

return;

}

if(nota>=55)
{

resultado.value="APROBADO";

}
else
{

resultado.value="DESAPROBADO";

}

}

</script>

<?php

include "../includes/footer.php";

?>