<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/editar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

administradorDocente();

$pdo = Conexion::obtener();

if (empty($_SESSION["csrf_editar_postulante"])) {
    $_SESSION["csrf_editar_postulante"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_editar_postulante"];

/*
|--------------------------------------------------------------------------
| Validar ID
|--------------------------------------------------------------------------
*/

$idPostulante = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idPostulante || $idPostulante < 1) {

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

/*
|--------------------------------------------------------------------------
| Obtener postulante
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare(
        "SELECT
            id_postulante,
            codigo_postulante,
            dni,
            apellido_paterno,
            apellido_materno,
            nombres,
            fecha_nacimiento,
            sexo,
            correo,
            celular,
            direccion,
            id_carrera,
            foto,
            estado_postulacion
         FROM postulantes
         WHERE id_postulante = ?
         LIMIT 1"
    );

    $stmt->execute([
        $idPostulante
    ]);

    $postulante = $stmt->fetch(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $error) {

    error_log(
        "Error al cargar postulante para edición: "
        . $error->getMessage()
    );

    $_SESSION["error"] =
        "No se pudo cargar la información del postulante.";

    header(
        "Location: "
        . URL_BASE
        . "postulantes/listar.php"
    );

    exit();
}

if (!$postulante) {

    $_SESSION["error"] =
        "El postulante no fue encontrado.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Obtener carreras activas
|--------------------------------------------------------------------------
*/

try {

    $carreras = $pdo->query(
        "SELECT
            id_carrera,
            codigo,
            nombre,
            vacantes
         FROM carreras
         WHERE estado = 1
            OR id_carrera = " . (int) $postulante["id_carrera"] . "
         ORDER BY estado DESC, nombre ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al cargar carreras: "
        .
        $error->getMessage()
    );

    $carreras = [];

    $_SESSION["error"] =
        "No se pudieron cargar las carreras.";
}

/*
|--------------------------------------------------------------------------
| Preparar fotografía
|--------------------------------------------------------------------------
*/

$rutaFoto =
    URL_BASE
    .
    "assets/img/sin_foto.png";

$nombreFoto = trim(
    (string) (
        $postulante["foto"]
        ?? ""
    )
);

if ($nombreFoto !== "") {

    $rutaFisica =
        __DIR__
        .
        "/../fotos/"
        .
        basename($nombreFoto);

    if (is_file($rutaFisica)) {

        $rutaFoto =
            URL_BASE
            .
            "fotos/"
            .
            rawurlencode(
                basename($nombreFoto)
            );
    }
}

require __DIR__ . "/../includes/header.php";

?>

<div class="row justify-content-center">

    <div class="col-xl-10">

        <div class="card shadow">

            <div class="card-header bg-warning text-dark">

                <h4 class="mb-0">

                    <i class="fa-solid fa-user-pen"></i>

                    Editar Postulante

                </h4>

            </div>

            <div class="card-body">

                <?php if (empty($carreras)): ?>

                    <div class="alert alert-warning">

                        <i class="fa-solid fa-triangle-exclamation"></i>

                        No existen carreras activas disponibles.

                    </div>

                <?php endif; ?>

                <form
                    action="<?= URL_BASE ?>postulantes/actualizar.php"
                    method="POST"
                    enctype="multipart/form-data"
                    id="formEditarPostulante"
                    autocomplete="off"
                >

                    <input
                        type="hidden"
                        name="id_postulante"
                        value="<?= (int) $postulante["id_postulante"] ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <div class="row">

                        <div class="col-md-4 text-center mb-4">

                            <img
                                src="<?= htmlspecialchars(
        $rutaFoto,
        ENT_QUOTES,
        "UTF-8"
    ) ?>"
                                id="vistaPrevia"
                                alt="Fotografía del postulante"
                                class="img-thumbnail"
                                loading="eager"
                                decoding="async"
                                style="
                                    width: 190px;
                                    height: 220px;
                                    object-fit: cover;
                                "
                            >

                            <div class="mt-3">

                                <label
                                    for="foto"
                                    class="form-label"
                                >

                                    Cambiar fotografía

                                </label>

                                <input
                                    type="file"
                                    name="foto"
                                    id="foto"
                                    class="form-control"
                                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                    capture="user"
                                >

                                <div class="form-text">

                                    JPG o PNG. Máximo 2 MB.

                                </div>

                            </div>

                        </div>

                        <div class="col-md-8">

                            <div class="row">

                                <div class="col-md-6 mb-3">

                                    <label class="form-label">

                                        Código

                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        value="<?= htmlspecialchars(
                                            $postulante["codigo_postulante"]
                                            ?? ""
                                        ) ?>"
                                        readonly
                                    >

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label
                                        for="dni"
                                        class="form-label"
                                    >

                                        DNI

                                    </label>

                                    <input
                                        type="text"
                                        name="dni"
                                        id="dni"
                                        class="form-control"
                                        value="<?= htmlspecialchars(
                                            $postulante["dni"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                        minlength="8"
                                        maxlength="8"
                                        pattern="[0-9]{8}"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        required
                                    >

                                    <div class="form-text">
                                        Ingrese exactamente 8 dígitos.
                                    </div>

                                </div>

                                <div class="col-md-4 mb-3">

                                    <label
                                        for="apellido_paterno"
                                        class="form-label"
                                    >

                                        Apellido paterno

                                    </label>

                                    <input
                                        type="text"
                                        name="apellido_paterno"
                                        id="apellido_paterno"
                                        autocomplete="family-name"
                                        class="form-control text-uppercase"
                                        maxlength="80"
                                        value="<?= htmlspecialchars(
                                            $postulante["apellido_paterno"]
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <div class="col-md-4 mb-3">

                                    <label
                                        for="apellido_materno"
                                        class="form-label"
                                    >

                                        Apellido materno

                                    </label>

                                    <input
                                        type="text"
                                        name="apellido_materno"
                                        id="apellido_materno"
                                        autocomplete="additional-name"
                                        class="form-control text-uppercase"
                                        maxlength="80"
                                        value="<?= htmlspecialchars(
                                            $postulante["apellido_materno"]
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <div class="col-md-4 mb-3">

                                    <label
                                        for="nombres"
                                        class="form-label"
                                    >

                                        Nombres

                                    </label>

                                    <input
                                        type="text"
                                        name="nombres"
                                        id="nombres"
                                        autocomplete="given-name"
                                        class="form-control text-uppercase"
                                        maxlength="150"
                                        value="<?= htmlspecialchars(
                                            $postulante["nombres"]
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label
                                        for="fecha_nacimiento"
                                        class="form-label"
                                    >

                                        Fecha de nacimiento

                                    </label>

                                    <input
                                        type="date"
                                        name="fecha_nacimiento"
                                        id="fecha_nacimiento"
                                        autocomplete="bday"
                                        class="form-control"
                                        value="<?= htmlspecialchars(
                                            $postulante["fecha_nacimiento"]
                                            ?? ""
                                        ) ?>"
                                        max="<?= date("Y-m-d") ?>"
                                        required
                                    >

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label
                                        for="sexo"
                                        class="form-label"
                                    >

                                        Sexo

                                    </label>

                                    <select
                                        name="sexo"
                                        id="sexo"
                                        class="form-select"
                                        required
                                    >

                                        <option value="">
                                            Seleccione
                                        </option>

                                        <option
                                            value="M"
                                            <?= ($postulante["sexo"] ?? "") === "M"
                                                ? "selected"
                                                : "" ?>
                                        >
                                            Masculino
                                        </option>

                                        <option
                                            value="F"
                                            <?= ($postulante["sexo"] ?? "") === "F"
                                                ? "selected"
                                                : "" ?>
                                        >
                                            Femenino
                                        </option>

                                    </select>

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label
                                        for="correo"
                                        class="form-label"
                                    >

                                        Correo

                                    </label>

                                    <input
                                        type="email"
                                        name="correo"
                                        id="correo"
                                        autocomplete="email"
                                        class="form-control"
                                        maxlength="150"
                                        value="<?= htmlspecialchars(
                                            $postulante["correo"]
                                            ?? ""
                                        ) ?>"
                                    >

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label
                                        for="celular"
                                        class="form-label"
                                    >

                                        Celular

                                    </label>

                                    <input
                                        type="text"
                                        name="celular"
                                        id="celular"
                                        autocomplete="tel"
                                        class="form-control"
                                        maxlength="9"
                                        inputmode="numeric"
                                        pattern="[0-9]{9}"
                                        value="<?= htmlspecialchars(
                                            $postulante["celular"]
                                            ?? ""
                                        ) ?>"
                                    >

                                </div>

                                <div class="col-md-12 mb-3">

                                    <label
                                        for="direccion"
                                        class="form-label"
                                    >

                                        Dirección

                                    </label>

                                    <input
                                        type="text"
                                        name="direccion"
                                        id="direccion"
                                        autocomplete="street-address"
                                        class="form-control"
                                        maxlength="255"
                                        value="<?= htmlspecialchars(
                                            $postulante["direccion"]
                                            ?? ""
                                        ) ?>"
                                    >

                                </div>

                                <div class="col-md-8 mb-3">

                                    <label
                                        for="id_carrera"
                                        class="form-label"
                                    >

                                        Carrera

                                    </label>

                                    <select
                                        name="id_carrera"
                                        id="id_carrera"
                                        class="form-select"
                                        required
                                        <?= empty($carreras)
                                            ? "disabled"
                                            : "" ?>
                                    >

                                        <?php foreach ($carreras as $carrera): ?>

                                            <option
                                                value="<?= (int) $carrera["id_carrera"] ?>"
                                                data-vacantes="<?= (int) ($carrera["vacantes"] ?? 0) ?>"
                                                <?= (int) $carrera["id_carrera"]
                                                    ===
                                                    (int) $postulante["id_carrera"]
                                                    ? "selected"
                                                    : "" ?>
                                            >

                                                <?= htmlspecialchars(
                                                    $carrera["codigo"]
                                                    .
                                                    " - "
                                                    .
                                                    $carrera["nombre"]
                                                    .
                                                    " ("
                                                    .
                                                    (int) ($carrera["vacantes"] ?? 0)
                                                    .
                                                    " vacantes)"
                                                ) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <div
                                        id="mensajeVacantes"
                                        class="form-text"
                                        aria-live="polite"
                                    ></div>

                                </div>

                                <div class="col-md-4 mb-3">

                                    <label
                                        for="estado_postulacion"
                                        class="form-label"
                                    >

                                        Estado

                                    </label>

                                    <?php

                                    $estadoActual = strtoupper(
                                        trim(
                                            (string) (
                                                $postulante["estado_postulacion"]
                                                ?? "REGISTRADO"
                                            )
                                        )
                                    );

                                    ?>

                                    <select
                                        name="estado_postulacion"
                                        id="estado_postulacion"
                                        class="form-select"
                                        required
                                    >

                                        <?php foreach (
                                            [
                                                "REGISTRADO",
                                                "EVALUADO",
                                                "ADMITIDO",
                                                "NO ADMITIDO"
                                            ] as $estado
                                        ): ?>

                                            <option
                                                value="<?= $estado ?>"
                                                <?= $estadoActual === $estado
                                                    ? "selected"
                                                    : "" ?>
                                            >

                                                <?= $estado ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                            </div>

                        </div>

                    </div>

                    <hr>

                    <div class="text-end">

                        <a
                            href="<?= URL_BASE ?>postulantes/listar.php"
                            class="btn btn-secondary"
                        >

                            <i class="fa-solid fa-arrow-left"></i>

                            Volver

                        </a>

                        <button
                            type="submit"
                            class="btn btn-warning"
                            id="btnActualizarPostulante"
                            <?= empty($carreras)
                                ? "disabled"
                                : "" ?>
                        >

                            <i class="fa-solid fa-floppy-disk"></i>

                            Actualizar postulante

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
        document.getElementById("formEditarPostulante");

    const campoFoto =
        document.getElementById("foto");

    const vistaPrevia =
        document.getElementById("vistaPrevia");

    const campoCelular =
        document.getElementById("celular");

    const campoCorreo =
        document.getElementById("correo");

    const campoDireccion =
        document.getElementById("direccion");

    const campoDni =
        document.getElementById("dni");

    if (campoDni) {
        campoDni.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, "").slice(0, 8);
        });
    }

    const campoCarrera =
        document.getElementById("id_carrera");

    const mensajeVacantes =
        document.getElementById("mensajeVacantes");

    const campoFechaNacimiento =
        document.getElementById("fecha_nacimiento");

    const botonEnviar =
        formulario
            ? formulario.querySelector(
                'button[type="submit"]'
            )
            : null;

    const fotoOriginal =
        vistaPrevia
            ? vistaPrevia.src
            : "";

    let urlTemporal = "";
    let enviandoFormulario = false;

    function normalizarEspacios(valor) {
        return valor
            .trim()
            .replace(/\s+/g, " ");
    }

    [
        "apellido_paterno",
        "apellido_materno",
        "nombres"
    ].forEach(function (idCampo) {

        const campo =
            document.getElementById(idCampo);

        if (!campo) {
            return;
        }

        campo.addEventListener(
            "input",
            function () {
                this.value =
                    this.value.toUpperCase();
            }
        );

        campo.addEventListener(
            "blur",
            function () {
                this.value =
                    normalizarEspacios(this.value)
                        .toUpperCase();
            }
        );
    });

    if (campoCelular) {
        campoCelular.addEventListener(
            "input",
            function () {
                this.value =
                    this.value
                        .replace(/\D/g, "")
                        .slice(0, 9);
            }
        );
    }

    if (campoCorreo) {
        campoCorreo.addEventListener(
            "blur",
            function () {
                this.value =
                    this.value
                        .trim()
                        .toLowerCase();
            }
        );
    }

    if (campoDireccion) {
        campoDireccion.addEventListener(
            "blur",
            function () {
                this.value =
                    normalizarEspacios(this.value);
            }
        );
    }

    function actualizarVacantes() {

        if (!campoCarrera || !mensajeVacantes) {
            return;
        }

        const opcion =
            campoCarrera.options[
                campoCarrera.selectedIndex
            ];

        if (!opcion || campoCarrera.value === "") {
            mensajeVacantes.textContent = "";
            mensajeVacantes.className =
                "form-text";
            return;
        }

        const vacantes =
            Number(opcion.dataset.vacantes || 0);

        mensajeVacantes.textContent =
            "Vacantes configuradas: "
            + vacantes;

        mensajeVacantes.className =
            vacantes > 0
                ? "form-text text-success"
                : "form-text text-danger";
    }

    if (campoCarrera) {
        campoCarrera.addEventListener(
            "change",
            actualizarVacantes
        );

        actualizarVacantes();
    }

    if (
        campoFoto
        && vistaPrevia
    ) {
        campoFoto.addEventListener(
            "change",
            function () {

                const archivo =
                    this.files
                        ? this.files[0]
                        : null;

                if (urlTemporal !== "") {
                    URL.revokeObjectURL(urlTemporal);
                    urlTemporal = "";
                }

                if (!archivo) {
                    vistaPrevia.src = fotoOriginal;
                    return;
                }

                const tiposPermitidos = [
                    "image/jpeg",
                    "image/png"
                ];

                if (
                    !tiposPermitidos.includes(
                        archivo.type
                    )
                ) {
                    alert(
                        "La fotografía debe estar en formato JPG, JPEG o PNG."
                    );

                    this.value = "";
                    vistaPrevia.src = fotoOriginal;
                    return;
                }

                if (
                    archivo.size <= 0
                    ||
                    archivo.size
                    >
                    2 * 1024 * 1024
                ) {
                    alert(
                        "La fotografía no debe superar los 2 MB."
                    );

                    this.value = "";
                    vistaPrevia.src = fotoOriginal;
                    return;
                }

                urlTemporal =
                    URL.createObjectURL(archivo);

                vistaPrevia.onload =
                    function () {

                        if (urlTemporal !== "") {
                            URL.revokeObjectURL(
                                urlTemporal
                            );

                            urlTemporal = "";
                        }

                        vistaPrevia.onload =
                            null;
                    };

                vistaPrevia.src =
                    urlTemporal;
            }
        );
    }

    window.addEventListener(
        "beforeunload",
        function () {
            if (urlTemporal !== "") {
                URL.revokeObjectURL(urlTemporal);
            }
        }
    );

    if (!formulario) {
        return;
    }

    formulario.addEventListener(
        "submit",
        function (evento) {

            if (enviandoFormulario) {
                evento.preventDefault();
                return;
            }

            const celular =
                campoCelular
                    ? campoCelular.value.trim()
                    : "";

            if (
                celular !== ""
                && !/^[0-9]{9}$/.test(celular)
            ) {
                evento.preventDefault();

                alert(
                    "El celular debe tener exactamente 9 dígitos."
                );

                campoCelular.focus();
                return;
            }

            if (
                campoCorreo
                && campoCorreo.value !== ""
                && !campoCorreo.checkValidity()
            ) {
                evento.preventDefault();

                alert(
                    "Ingrese un correo electrónico válido."
                );

                campoCorreo.focus();
                return;
            }

            if (
                campoFechaNacimiento
                && campoFechaNacimiento.value !== ""
            ) {
                const fecha =
                    new Date(
                        campoFechaNacimiento.value
                        + "T00:00:00"
                    );

                const hoy =
                    new Date();

                hoy.setHours(
                    0,
                    0,
                    0,
                    0
                );

                if (
                    Number.isNaN(
                        fecha.getTime()
                    )
                ) {

                    evento.preventDefault();

                    alert(
                        "La fecha de nacimiento no es válida."
                    );

                    campoFechaNacimiento.focus();
                    return;
                }

                const fechaMinima =
                    new Date(
                        "1900-01-01T00:00:00"
                    );

                if (fecha < fechaMinima) {

                    evento.preventDefault();

                    alert(
                        "La fecha de nacimiento no es válida."
                    );

                    campoFechaNacimiento.focus();
                    return;
                }

                if (fecha > hoy) {
                    evento.preventDefault();

                    alert(
                        "La fecha de nacimiento no puede ser futura."
                    );

                    campoFechaNacimiento.focus();
                    return;
                }
            }

            if (
                campoCarrera
                && campoCarrera.value === ""
            ) {
                evento.preventDefault();

                alert(
                    "Seleccione una carrera válida."
                );

                campoCarrera.focus();
                return;
            }

            if (!formulario.checkValidity()) {
                evento.preventDefault();
                formulario.reportValidity();
                return;
            }

            enviandoFormulario = true;

            if (botonEnviar) {
                botonEnviar.disabled = true;
                botonEnviar.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Actualizando...';
            }
        }
    );
    window.addEventListener(
        "pageshow",
        function () {

            enviandoFormulario = false;

            if (botonEnviar) {
                botonEnviar.disabled = false;
                botonEnviar.innerHTML =
                    '<i class="fa-solid fa-floppy-disk"></i> Actualizar postulante';
            }
        }
    );

});

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>