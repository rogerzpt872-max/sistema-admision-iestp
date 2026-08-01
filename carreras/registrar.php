<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carreras/registrar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();

soloAdministrador();

if (empty($_SESSION["csrf_registrar_carrera"])) {
    $_SESSION["csrf_registrar_carrera"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_registrar_carrera"];

include __DIR__ . "/../includes/header.php";

?>

<div class="row justify-content-center">

<div class="col-lg-8">

<div class="card shadow">

<div class="card-header bg-primary text-white">

<h4>

<i class="fa-solid fa-building-columns"></i>

Registrar Carrera

</h4>

</div>

<div class="card-body">

<form

action="<?= URL_BASE ?>carreras/guardar.php"

method="POST"

autocomplete="off"
id="formRegistrarCarrera">

<input
type="hidden"
name="csrf_token"
value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">

<div class="row">

<div class="col-md-4 mb-3">

<label class="form-label">

Código

</label>

<input

type="text"

name="codigo"
id="codigo"
class="form-control text-uppercase"
pattern="[A-Za-z0-9._-]{2,10}"
autocomplete="off"

maxlength="10"

required>

</div>

<div class="col-md-8 mb-3">

<label class="form-label">

Nombre de la Carrera

</label>

<input

type="text"

name="nombre"
id="nombre"
class="form-control"
autocomplete="off"

maxlength="150"

required>

</div>

</div>

<div class="mb-3">

<label class="form-label">

Descripción

</label>

<textarea

name="descripcion"
id="descripcion"
rows="4"
maxlength="500"

class="form-control"></textarea>

</div>

<div class="row">

<div class="col-md-4 mb-3">

<label class="form-label">

Vacantes

</label>

<input

type="number"

name="vacantes"
id="vacantes"
class="form-control"
inputmode="numeric"

min="1"

max="999"

value="40"

required>

</div>

<div class="col-md-4 mb-3">

<label class="form-label" for="color_carnet">

Color del carnet

</label>

<input
 type="color"
 name="color_carnet"
 id="color_carnet"
 class="form-control form-control-color w-100"
 value="#0D6EFD"
 title="Seleccione el color identificador del programa">

<small class="text-muted">Se aplicará automáticamente al carnet.</small>

</div>

<div class="col-md-4 mb-3">

<label class="form-label">

Estado

</label>

<select

name="estado"
id="estado"
class="form-select">

<option value="1">

Activo

</option>

<option value="0">

Inactivo

</option>

</select>

</div>

</div>

<hr>

<div class="text-end">

<a

href="listar.php"

class="btn btn-secondary">

<i class="fa-solid fa-arrow-left"></i>

Volver

</a>

<button

type="submit"

class="btn btn-success"
id="btnGuardarCarrera">

<i class="fa-solid fa-floppy-disk"></i>

Guardar Carrera

</button>

</div>

</form>

</div>

</div>

</div>

</div>

<script>

document.addEventListener("DOMContentLoaded", function () {

    const formulario =
        document.getElementById("formRegistrarCarrera");

    const codigo =
        document.getElementById("codigo");

    const nombre =
        document.getElementById("nombre");

    const descripcion =
        document.getElementById("descripcion");

    const vacantes =
        document.getElementById("vacantes");

    const boton =
        document.getElementById("btnGuardarCarrera");

    function normalizarEspacios(valor) {
        return valor
            .trim()
            .replace(/\s+/g, " ");
    }

    if (codigo) {
        codigo.addEventListener("input", function () {
            this.value =
                this.value
                    .toUpperCase()
                    .replace(/[^A-Z0-9._-]/g, "")
                    .slice(0, 10);
        });
    }

    if (nombre) {
        nombre.addEventListener("blur", function () {
            this.value =
                normalizarEspacios(this.value);
        });
    }

    if (descripcion) {
        descripcion.addEventListener("blur", function () {
            this.value =
                normalizarEspacios(this.value);
        });
    }

    if (vacantes) {
        vacantes.addEventListener("input", function () {
            this.value =
                this.value.replace(/\D/g, "");
        });
    }

    if (formulario) {
        formulario.addEventListener("submit", function (evento) {

            const valorCodigo =
                codigo ? codigo.value.trim() : "";

            const valorNombre =
                nombre ? normalizarEspacios(nombre.value) : "";

            const valorVacantes =
                vacantes ? Number(vacantes.value) : 0;

            if (!/^[A-Z0-9._-]{2,10}$/.test(valorCodigo)) {
                evento.preventDefault();
                alert(
                    "El código debe tener entre 2 y 10 caracteres y solo puede contener letras, números, punto, guion o guion bajo."
                );
                codigo.focus();
                return;
            }

            if (
                valorNombre.length < 3
                || valorNombre.length > 150
            ) {
                evento.preventDefault();
                alert(
                    "El nombre de la carrera debe tener entre 3 y 150 caracteres."
                );
                nombre.focus();
                return;
            }

            if (
                !Number.isInteger(valorVacantes)
                || valorVacantes < 1
                || valorVacantes > 999
            ) {
                evento.preventDefault();
                alert(
                    "Las vacantes deben estar entre 1 y 999."
                );
                vacantes.focus();
                return;
            }

            if (boton) {
                boton.disabled = true;
                boton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';
            }
        });
    }
});

</script>

<?php include __DIR__ . "/../includes/footer.php"; ?>