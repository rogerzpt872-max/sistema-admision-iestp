<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carreras/editar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/helpers.php";

verificarSesion();
soloAdministrador();

if (empty($_SESSION["csrf_editar_carrera"])) {
    $_SESSION["csrf_editar_carrera"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_editar_carrera"];

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$id || $id <= 0) {

    $_SESSION["error"] =
        "La carrera seleccionada no es válida.";

    header(
        "Location: "
        . URL_BASE
        . "carreras/listar.php"
    );

    exit();
}

$pdo = Conexion::obtener();

try {

    $sql = "SELECT *
            FROM carreras
            WHERE id_carrera = ?
            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $id
    ]);

    $carrera = $stmt->fetch(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $error) {

    error_log(
        "Error al cargar carrera para edición: "
        . $error->getMessage()
    );

    $_SESSION["error"] =
        "No se pudo cargar la carrera.";

    header(
        "Location: "
        . URL_BASE
        . "carreras/listar.php"
    );

    exit();
}

if (!$carrera) {

    $_SESSION["error"] = "Carrera inexistente.";

    header("Location: listar.php");
    exit();

}

include __DIR__ . "/../includes/header.php";

?>

<div class="row justify-content-center">

<div class="col-lg-8">

<div class="card shadow">

<div class="card-header bg-warning">

<h4>

<i class="fa-solid fa-pen"></i>

Editar Carrera

</h4>

</div>

<div class="card-body">

<form
id="formEditarCarrera"
action="<?= URL_BASE ?>carreras/actualizar.php"
method="POST">

<input
type="hidden"
name="id_carrera"
value="<?= $carrera["id_carrera"] ?>">

<input
type="hidden"
name="csrf_token"
value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">

<div class="row">

<div class="col-md-4 mb-3">

<label>

Código

</label>

<input

type="text"

name="codigo"
id="codigo"
class="form-control text-uppercase"
maxlength="10"
pattern="[A-Za-z0-9._-]{2,10}"

value="<?= htmlspecialchars($carrera["codigo"]) ?>"

required>

</div>

<div class="col-md-8 mb-3">

<label>

Nombre

</label>

<input

type="text"

name="nombre"
id="nombre"
class="form-control"
maxlength="150"

value="<?= htmlspecialchars($carrera["nombre"]) ?>"

required>

</div>

</div>

<div class="mb-3">

<label>

Descripción

</label>

<textarea

name="descripcion"
id="descripcion"
class="form-control"
maxlength="500"

rows="4"><?= htmlspecialchars($carrera["descripcion"]) ?></textarea>

</div>

<div class="row">

<div class="col-md-4">

<label>

Vacantes

</label>

<input

type="number"

name="vacantes"
id="vacantes"
class="form-control"
min="1"
max="999"
inputmode="numeric"

value="<?= $carrera["vacantes"] ?>"

required>

</div>

<div class="col-md-4">

<label for="color_carnet">

Color del carnet

</label>

<input
 type="color"
 name="color_carnet"
 id="color_carnet"
 class="form-control form-control-color w-100"
 value="<?= htmlspecialchars($carrera["color_carnet"] ?? "#0D6EFD", ENT_QUOTES, "UTF-8") ?>"
 title="Seleccione el color identificador del programa">

<small class="text-muted">Vista previa automática en el carnet.</small>

</div>

<div class="col-md-4">

<label>

Estado

</label>

<select

name="estado"
id="estado"
class="form-select">

<option
value="1"

<?= $carrera["estado"]==1 ? "selected" : "" ?>>

Activo

</option>

<option
value="0"

<?= $carrera["estado"]==0 ? "selected" : "" ?>>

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

Volver

</a>

<button
type="submit"
class="btn btn-warning">

Actualizar Carrera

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
        document.getElementById("formEditarCarrera");

    const codigo =
        document.getElementById("codigo");

    const nombre =
        document.getElementById("nombre");

    const descripcion =
        document.getElementById("descripcion");

    const vacantes =
        document.getElementById("vacantes");

    const boton =
        document.getElementById("btnActualizarCarrera");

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
                    '<i class="fa-solid fa-spinner fa-spin"></i> Actualizando...';
            }
        });
    }
});

</script>

<?php include __DIR__ . "/../includes/footer.php"; ?>