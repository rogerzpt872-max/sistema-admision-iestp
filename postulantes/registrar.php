<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/registrar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

/*
|--------------------------------------------------------------------------
| Permisos
|--------------------------------------------------------------------------
*/

administradorDocente();

$pdo = Conexion::obtener();

if (empty($_SESSION["csrf_postulante"])) {
    $_SESSION["csrf_postulante"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_postulante"];

/*
|--------------------------------------------------------------------------
| Obtener carreras activas
|--------------------------------------------------------------------------
*/

try {

    $sql = "SELECT
                id_carrera,
                codigo,
                nombre,
                vacantes
            FROM carreras
            WHERE estado = 1
            ORDER BY nombre ASC";

    $carreras = $pdo
        ->query($sql)
        ->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al cargar carreras: "
        .
        $error->getMessage()
    );

    $carreras = [];

    $_SESSION["error"] =
        "No se pudieron cargar las carreras disponibles.";
}

require __DIR__ . "/../includes/header.php";

?>

<div class="row justify-content-center">

    <div class="col-xl-10">

        <div class="card shadow">

            <div class="card-header bg-primary text-white">

                <h4 class="mb-0">

                    <i class="fa-solid fa-user-plus"></i>

                    Registrar Postulante

                </h4>

            </div>

            <div class="card-body">

                <?php if (empty($carreras)): ?>

                    <div class="alert alert-warning">

                        <i class="fa-solid fa-triangle-exclamation"></i>

                        No existen carreras activas. Primero registre o
                        active una carrera.

                    </div>

                <?php endif; ?>

                <form
                    action="<?= URL_BASE ?>postulantes/guardar.php"
                    method="POST"
                    enctype="multipart/form-data"
                    id="formPostulante"
                    autocomplete="off"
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

                    <input
                        type="hidden"
                        name="foto_camara"
                        id="foto_camara"
                        value=""
                    >

                    <h5 class="text-primary mb-3">

                        <i class="fa-solid fa-address-card"></i>

                        Datos personales

                    </h5>

                    <div class="row">

                        <div class="col-md-5 mb-3">

                            <label
                                for="dni"
                                class="form-label"
                            >

                                DNI

                            </label>

                            <div class="input-group">

                                <input
                                    type="text"
                                    name="dni"
                                    id="dni"
                                    class="form-control"
                                    maxlength="8"
                                    minlength="8"
                                    inputmode="numeric"
                                    pattern="[0-9]{8}"
                                    placeholder="Ingrese 8 dígitos"
                                    required
                                >

                                <button
                                    type="button"
                                    id="btnConsultarDni"
                                    class="btn btn-info text-white"
                                >

                                    <i class="fa-solid fa-magnifying-glass"></i>

                                    Consultar DNI

                                </button>

                            </div>

                            <div
                                id="mensajeDni"
                                class="form-text"
                                aria-live="polite"
                            ></div>

                        </div>

                        <div class="col-md-7 mb-3">

                            <label class="form-label">

                                Código del postulante

                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="Se generará automáticamente"
                                readonly
                            >

                        </div>

                    </div>

                    <div class="row">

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
                                class="form-control text-uppercase"
                                maxlength="80"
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
                                class="form-control text-uppercase"
                                maxlength="80"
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
                                class="form-control text-uppercase"
                                maxlength="150"
                                required
                            >

                        </div>

                    </div>

                    <div class="row">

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
                                class="form-control"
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

                                <option value="M">
                                    Masculino
                                </option>

                                <option value="F">
                                    Femenino
                                </option>

                            </select>

                        </div>

                    </div>

                    <hr>

                    <h5 class="text-primary mb-3">

                        <i class="fa-solid fa-phone"></i>

                        Datos de contacto

                    </h5>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label
                                for="correo"
                                class="form-label"
                            >

                                Correo electrónico

                            </label>

                            <input
                                type="email"
                                name="correo"
                                id="correo"
                                class="form-control"
                                maxlength="150"
                                placeholder="ejemplo@correo.com"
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
                                class="form-control"
                                maxlength="9"
                                inputmode="numeric"
                                pattern="[0-9]{9}"
                                placeholder="987654321"
                            >

                        </div>

                    </div>

                    <div class="mb-3">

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
                            class="form-control"
                            maxlength="255"
                            placeholder="Ingrese la dirección"
                        >

                    </div>

                    <hr>

                    <h5 class="text-primary mb-3">

                        <i class="fa-solid fa-graduation-cap"></i>

                        Datos académicos

                    </h5>

                    <div class="mb-3">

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

                            <option value="">
                                Seleccione una carrera
                            </option>

                            <?php foreach ($carreras as $carrera): ?>

                                <option
                                    value="<?= (int) $carrera["id_carrera"] ?>"
                                    data-vacantes="<?= (int) $carrera["vacantes"] ?>"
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
                                        $carrera["vacantes"]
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

                    <hr>


                    <style>
                        .modulo-camara {
                            max-width: 980px;
                            margin: 0 auto;
                        }

                        .camara-card,
                        .preview-card {
                            height: 100%;
                        }

                        .camara-marco {
                            width: 100%;
                            max-width: 620px;
                            height: 330px;
                            margin: 0 auto;
                            background: #202428;
                            border: 1px solid #ced4da;
                            border-radius: 12px;
                            overflow: hidden;
                            position: relative;
                        }

                        #videoCamara {
                            width: 100%;
                            height: 100%;
                            display: block;
                            object-fit: cover;
                            background: #202428;
                        }

                        .camara-botones {
                            display: flex;
                            flex-wrap: wrap;
                            justify-content: center;
                            gap: 8px;
                        }

                        .camara-botones .btn {
                            min-width: 145px;
                        }

                        #vistaPrevia {
                            width: 190px;
                            height: 228px;
                            object-fit: cover;
                            border-radius: 10px;
                        }

                        .preview-card .card-body {
                            display: flex;
                            flex-direction: column;
                            justify-content: flex-start;
                        }

                        @media (max-width: 991.98px) {
                            .camara-marco {
                                height: 300px;
                            }
                        }

                        @media (max-width: 575.98px) {
                            .camara-marco {
                                height: 240px;
                            }

                            .camara-botones .btn {
                                width: 100%;
                                min-width: 0;
                            }

                            #vistaPrevia {
                                width: 170px;
                                height: 204px;
                            }
                        }
                    </style>

                    <h5 class="text-primary mb-3">

                        <i class="fa-solid fa-camera"></i>

                        Fotografía del postulante

                    </h5>

                    <div class="alert alert-info">

                        La fotografía puede tomarse con la cámara web o
                        seleccionarse desde el equipo. Al guardar, el archivo
                        se almacenará usando el DNI, por ejemplo:

                        <strong>74347189.jpg</strong>

                    </div>

                    <div class="row g-4 modulo-camara">

                        <div class="col-lg-7 col-xl-7">

                            <div class="card border-primary camara-card">

                                <div class="card-header bg-primary text-white">

                                    <i class="fa-solid fa-video"></i>

                                    Cámara web

                                </div>

                                <div class="card-body">

                                    <div
                                        class="camara-marco mb-3"
                                    >

                                        <video
                                            id="videoCamara"
                                            autoplay
                                            playsinline
                                            muted
                                        ></video>

                                        <canvas
                                            id="lienzoCamara"
                                            width="640"
                                            height="480"
                                            class="d-none"
                                        ></canvas>

                                    </div>

                                    <div class="camara-botones">

                                        <button
                                            type="button"
                                            id="btnActivarCamara"
                                            class="btn btn-primary"
                                        >

                                            <i class="fa-solid fa-video"></i>

                                            Activar cámara

                                        </button>

                                        <button
                                            type="button"
                                            id="btnTomarFoto"
                                            class="btn btn-success"
                                            disabled
                                        >

                                            <i class="fa-solid fa-camera"></i>

                                            Tomar fotografía

                                        </button>

                                        <button
                                            type="button"
                                            id="btnRepetirFoto"
                                            class="btn btn-warning"
                                            disabled
                                        >

                                            <i class="fa-solid fa-rotate-left"></i>

                                            Repetir

                                        </button>

                                        <button
                                            type="button"
                                            id="btnApagarCamara"
                                            class="btn btn-danger"
                                            disabled
                                        >

                                            <i class="fa-solid fa-video-slash"></i>

                                            Apagar cámara

                                        </button>

                                    </div>

                                    <div
                                        id="mensajeCamara"
                                        class="form-text mt-2"
                                        aria-live="polite"
                                    ></div>

                                </div>

                            </div>

                        </div>

                        <div class="col-lg-5 col-xl-5">

                            <div class="card h-100 preview-card">

                                <div class="card-header">

                                    Vista previa

                                </div>

                                <div class="card-body text-center">

                                    <img
                                        id="vistaPrevia"
                                        src="<?= URL_BASE ?>assets/img/sin_foto.png"
                                        alt="Vista previa"
                                        class="img-thumbnail mb-3"
                                    >

                                    <div class="w-100 mx-auto" style="max-width: 360px;">

                                    <label
                                        for="foto"
                                        class="form-label d-block text-start"
                                    >

                                        O seleccionar una fotografía

                                    </label>

                                    <input
                                        type="file"
                                        name="foto"
                                        id="foto"
                                        class="form-control"
                                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                        capture="user"
                                    >

                                    <div class="form-text text-start">

                                        JPG, JPEG o PNG. Máximo 2 MB.
                                        Si toma una fotografía con la cámara,
                                        esta tendrá prioridad.

                                    </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                    <hr>

                    <div class="d-flex justify-content-end gap-2">

                        <a
                            href="<?= URL_BASE ?>postulantes/listar.php"
                            class="btn btn-secondary"
                        >

                            <i class="fa-solid fa-arrow-left"></i>

                            Cancelar

                        </a>

                        <button
                            type="reset"
                            class="btn btn-warning"
                            id="btnLimpiar"
                        >

                            <i class="fa-solid fa-eraser"></i>

                            Limpiar

                        </button>

                        <button
                            type="submit"
                            class="btn btn-success"
                            id="btnGuardarPostulante"
                            <?= empty($carreras)
                                ? "disabled"
                                : "" ?>
                        >

                            <i class="fa-solid fa-floppy-disk"></i>

                            Guardar postulante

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
        document.getElementById("formPostulante");

    const campoDni =
        document.getElementById("dni");

    const campoCelular =
        document.getElementById("celular");

    const campoCorreo =
        document.getElementById("correo");

    const campoFechaNacimiento =
        document.getElementById("fecha_nacimiento");

    const campoCarrera =
        document.getElementById("id_carrera");

    const mensajeVacantes =
        document.getElementById("mensajeVacantes");

    const campoFoto =
        document.getElementById("foto");

    const vistaPrevia =
        document.getElementById("vistaPrevia");

    const botonConsultar =
        document.getElementById("btnConsultarDni");

    const mensajeDni =
        document.getElementById("mensajeDni");

    const botonLimpiar =
        document.getElementById("btnLimpiar");

    const botonGuardar =
        document.getElementById("btnGuardarPostulante");

    const imagenPredeterminada =
        "<?= URL_BASE ?>assets/img/sin_foto.png";

    const videoCamara =
        document.getElementById("videoCamara");

    const lienzoCamara =
        document.getElementById("lienzoCamara");

    const fotoCamara =
        document.getElementById("foto_camara");

    const btnActivarCamara =
        document.getElementById("btnActivarCamara");

    const btnTomarFoto =
        document.getElementById("btnTomarFoto");

    const btnRepetirFoto =
        document.getElementById("btnRepetirFoto");

    const btnApagarCamara =
        document.getElementById("btnApagarCamara");

    const mensajeCamara =
        document.getElementById("mensajeCamara");

    let flujoCamara = null;
    let enviandoFormulario = false;
    let activandoCamara = false;
    let controladorConsultaDni = null;

    function limpiarSoloNumeros(campo, limite) {
        if (!campo) {
            return;
        }

        campo.value = campo.value
            .replace(/\D/g, "")
            .slice(0, limite);
    }

    function apagarCamara() {
        if (flujoCamara) {
            flujoCamara
                .getTracks()
                .forEach(function (pista) {
                    pista.stop();
                });

            flujoCamara = null;
        }

        if (videoCamara) {
            videoCamara.srcObject = null;
        }

        if (btnTomarFoto) {
            btnTomarFoto.disabled = true;
        }

        if (btnApagarCamara) {
            btnApagarCamara.disabled = true;
        }
    }

    function actualizarVacantes() {
        if (!campoCarrera || !mensajeVacantes) {
            return;
        }

        const opcion =
            campoCarrera.options[campoCarrera.selectedIndex];

        if (!opcion || !opcion.value) {
            mensajeVacantes.textContent = "";
            mensajeVacantes.className = "form-text";
            return;
        }

        const vacantes =
            Number.parseInt(opcion.dataset.vacantes || "0", 10);

        mensajeVacantes.textContent =
            vacantes > 0
                ? "Vacantes registradas para esta carrera: " + vacantes + "."
                : "Esta carrera no tiene vacantes registradas.";

        mensajeVacantes.className =
            vacantes > 0
                ? "form-text text-success"
                : "form-text text-warning";
    }

    if (campoDni) {
        campoDni.addEventListener("input", function () {
            limpiarSoloNumeros(this, 8);
        });
    }

    if (campoCelular) {
        campoCelular.addEventListener("input", function () {
            limpiarSoloNumeros(this, 9);
        });
    }

    if (campoCorreo) {
        campoCorreo.addEventListener("blur", function () {
            this.value = this.value.trim().toLowerCase();
        });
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

        campo.addEventListener("input", function () {
            this.value = this.value
                .replace(/\s{2,}/g, " ")
                .toUpperCase();
        });

        campo.addEventListener("blur", function () {
            this.value = this.value.trim();
        });
    });

    if (campoCarrera) {
        campoCarrera.addEventListener(
            "change",
            actualizarVacantes
        );

        actualizarVacantes();
    }

    async function activarCamara() {

        if (
            activandoCamara
            || (
                flujoCamara
                && flujoCamara.active
            )
        ) {
            return;
        }

        if (
            !campoDni
            || !mensajeCamara
            || !videoCamara
        ) {
            return;
        }

        const dni = campoDni.value.trim();

        if (!/^[0-9]{8}$/.test(dni)) {
            mensajeCamara.className =
                "form-text mt-2 text-danger";

            mensajeCamara.textContent =
                "Ingrese primero un DNI válido de 8 dígitos.";

            campoDni.focus();
            return;
        }

        if (
            !navigator.mediaDevices
            || !navigator.mediaDevices.getUserMedia
        ) {
            mensajeCamara.className =
                "form-text mt-2 text-danger";

            mensajeCamara.textContent =
                "Este navegador no permite utilizar la cámara.";

            return;
        }

        try {

            activandoCamara = true;

            if (btnActivarCamara) {
                btnActivarCamara.disabled = true;
                btnActivarCamara.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Activando...';
            }

            apagarCamara();

            activandoCamara = true;

            flujoCamara =
                await navigator.mediaDevices.getUserMedia({
                    video: {
                        width: {
                            ideal: 640,
                            max: 1280
                        },
                        height: {
                            ideal: 480,
                            max: 720
                        },
                        aspectRatio: {
                            ideal: 4 / 3
                        },
                        facingMode: "user"
                    },
                    audio: false
                });

            videoCamara.srcObject = flujoCamara;
            await videoCamara.play();

            if (btnTomarFoto) {
                btnTomarFoto.disabled = false;
            }

            if (btnActivarCamara) {
                btnActivarCamara.disabled = true;
                btnActivarCamara.innerHTML =
                    '<i class="fa-solid fa-video"></i> Cámara activa';
            }

            if (btnApagarCamara) {
                btnApagarCamara.disabled = false;
            }

            if (btnRepetirFoto) {
                btnRepetirFoto.disabled = true;
            }

            mensajeCamara.className =
                "form-text mt-2 text-success";

            mensajeCamara.textContent =
                "Cámara activada correctamente.";

        } catch (error) {

            console.error(error);

            apagarCamara();

            let mensaje =
                "No se pudo acceder a la cámara.";

            if (
                error
                && typeof error === "object"
                && "name" in error
            ) {
                if (error.name === "NotAllowedError") {
                    mensaje =
                        "El permiso de la cámara fue rechazado.";
                } else if (error.name === "NotFoundError") {
                    mensaje =
                        "No se encontró una cámara disponible.";
                } else if (error.name === "NotReadableError") {
                    mensaje =
                        "La cámara está siendo utilizada por otra aplicación.";
                }
            }

            mensajeCamara.className =
                "form-text mt-2 text-danger";

            mensajeCamara.textContent =
                mensaje;

            if (btnActivarCamara) {
                btnActivarCamara.disabled = false;
                btnActivarCamara.innerHTML =
                    '<i class="fa-solid fa-video"></i> Activar cámara';
            }

            activandoCamara = false;
        }
    }

    function tomarFotografia() {

        if (
            !campoDni
            || !lienzoCamara
            || !videoCamara
            || !fotoCamara
            || !vistaPrevia
        ) {
            return;
        }

        const dni = campoDni.value.trim();

        if (!/^[0-9]{8}$/.test(dni)) {
            alert(
                "Ingrese primero un DNI válido de 8 dígitos."
            );

            campoDni.focus();
            return;
        }

        if (
            !flujoCamara
            || !flujoCamara.active
            || videoCamara.readyState < 2
        ) {
            alert(
                "Primero active la cámara y espere a que aparezca la imagen."
            );
            return;
        }

        const contexto =
            lienzoCamara.getContext("2d");

        if (!contexto) {
            alert(
                "No se pudo procesar la fotografía."
            );
            return;
        }

        lienzoCamara.width =
            videoCamara.videoWidth || 640;

        lienzoCamara.height =
            videoCamara.videoHeight || 480;

        contexto.drawImage(
            videoCamara,
            0,
            0,
            lienzoCamara.width,
            lienzoCamara.height
        );

        const imagen =
            lienzoCamara.toDataURL(
                "image/jpeg",
                0.85
            );

        fotoCamara.value = imagen;
        vistaPrevia.src = imagen;

        if (campoFoto) {
            campoFoto.value = "";
        }

        if (btnRepetirFoto) {
            btnRepetirFoto.disabled = false;
        }

        if (mensajeCamara) {
            mensajeCamara.className =
                "form-text mt-2 text-success";

            mensajeCamara.textContent =
                "Fotografía capturada. Se guardará como "
                + dni
                + ".jpg";
        }
    }

    function repetirFotografia() {

        if (fotoCamara) {
            fotoCamara.value = "";
        }

        if (vistaPrevia) {
            vistaPrevia.src =
                imagenPredeterminada;
        }

        if (btnRepetirFoto) {
            btnRepetirFoto.disabled = true;
        }

        if (mensajeCamara) {
            mensajeCamara.className =
                "form-text mt-2";

            mensajeCamara.textContent =
                "Puede tomar una nueva fotografía.";
        }
    }

    if (btnActivarCamara) {
        btnActivarCamara.addEventListener(
            "click",
            activarCamara
        );
    }

    if (btnTomarFoto) {
        btnTomarFoto.addEventListener(
            "click",
            tomarFotografia
        );
    }

    if (btnRepetirFoto) {
        btnRepetirFoto.addEventListener(
            "click",
            repetirFotografia
        );
    }

    if (btnApagarCamara) {
        btnApagarCamara.addEventListener(
            "click",
            function () {
                apagarCamara();

                if (mensajeCamara) {
                    mensajeCamara.className =
                        "form-text mt-2";

                    mensajeCamara.textContent =
                        "Cámara apagada.";
                }
            }
        );
    }

    window.addEventListener(
        "beforeunload",
        apagarCamara
    );

    window.addEventListener(
        "pagehide",
        apagarCamara
    );

    if (campoFoto) {
        campoFoto.addEventListener(
            "change",
            function () {

                const archivo = this.files[0];

                if (archivo) {
                    if (fotoCamara) {
                        fotoCamara.value = "";
                    }

                    if (btnRepetirFoto) {
                        btnRepetirFoto.disabled = true;
                    }
                }

                if (!archivo) {
                    if (vistaPrevia) {
                        vistaPrevia.src =
                            imagenPredeterminada;
                    }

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
                        "Seleccione una fotografía JPG, JPEG o PNG."
                    );

                    this.value = "";

                    if (vistaPrevia) {
                        vistaPrevia.src =
                            imagenPredeterminada;
                    }

                    return;
                }

                if (
                    archivo.size
                    > 2 * 1024 * 1024
                ) {
                    alert(
                        "La fotografía no debe superar los 2 MB."
                    );

                    this.value = "";

                    if (vistaPrevia) {
                        vistaPrevia.src =
                            imagenPredeterminada;
                    }

                    return;
                }

                const lector =
                    new FileReader();

                lector.onload =
                    function (evento) {
                        if (
                            vistaPrevia
                            && evento.target
                        ) {
                            vistaPrevia.src =
                                evento.target.result;
                        }
                    };

                lector.readAsDataURL(archivo);
            }
        );
    }

    if (
        botonConsultar
        && campoDni
        && mensajeDni
    ) {
        botonConsultar.addEventListener(
            "click",
            async function () {

                const dni =
                    campoDni.value.trim();

                mensajeDni.className =
                    "form-text";

                mensajeDni.textContent = "";

                if (!/^[0-9]{8}$/.test(dni)) {
                    mensajeDni.className =
                        "form-text text-danger";

                    mensajeDni.textContent =
                        "Ingrese un DNI válido de 8 dígitos.";

                    campoDni.focus();
                    return;
                }

                botonConsultar.disabled = true;
                botonConsultar.innerHTML =
                    '<span class="spinner-border spinner-border-sm"></span> Consultando';

                try {
                    const respuesta =
                        await fetch(
                            "<?= URL_BASE ?>api/api_consultar_dni.php?dni="
                            + encodeURIComponent(dni),
                            {
                                headers: {
                                    "Accept": "application/json"
                                },
                                cache: "no-store"
                            }
                        );

                    let datos;

                    try {
                        datos = await respuesta.json();
                    } catch (errorJson) {
                        throw new Error(
                            "La respuesta del servicio de DNI no es válida."
                        );
                    }

                    if (
                        !respuesta.ok
                        || !datos.exito
                    ) {
                        throw new Error(
                            datos.mensaje
                            || "No se encontraron datos."
                        );
                    }

                    const valores = {
                        apellido_paterno:
                            datos.apellido_paterno || "",
                        apellido_materno:
                            datos.apellido_materno || "",
                        nombres:
                            datos.nombres || "",
                        fecha_nacimiento:
                            datos.fecha_nacimiento || "",
                        sexo:
                            datos.sexo || ""
                    };

                    Object.entries(valores)
                        .forEach(function (entrada) {
                            const campo =
                                document.getElementById(
                                    entrada[0]
                                );

                            if (campo) {
                                campo.value = entrada[1];
                            }
                        });

                    mensajeDni.className =
                        "form-text text-success";

                    mensajeDni.textContent =
                        "Datos encontrados correctamente.";

                } catch (error) {
                    mensajeDni.className =
                        "form-text text-danger";

                    mensajeDni.textContent =
                        error instanceof Error
                            ? error.message
                            : "No se pudo consultar el DNI.";
                } finally {
                    botonConsultar.disabled = false;
                    botonConsultar.innerHTML =
                        '<i class="fa-solid fa-magnifying-glass"></i> Consultar DNI';
                }
            }
        );
    }

    if (botonLimpiar) {
        botonLimpiar.addEventListener(
            "click",
            function () {

                setTimeout(function () {

                    if (vistaPrevia) {
                        vistaPrevia.src =
                            imagenPredeterminada;
                    }

                    if (mensajeDni) {
                        mensajeDni.textContent = "";
                        mensajeDni.className =
                            "form-text";
                    }

                    if (fotoCamara) {
                        fotoCamara.value = "";
                    }

                    apagarCamara();

                    if (mensajeCamara) {
                        mensajeCamara.textContent = "";
                        mensajeCamara.className =
                            "form-text mt-2";
                    }

                    if (btnRepetirFoto) {
                        btnRepetirFoto.disabled = true;
                    }

                    actualizarVacantes();

                    enviandoFormulario = false;

                    if (botonGuardar) {
                        botonGuardar.disabled = false;
                        botonGuardar.innerHTML =
                            '<i class="fa-solid fa-floppy-disk"></i> Guardar postulante';
                    }

                }, 50);
            }
        );
    }

    if (formulario) {
        formulario.addEventListener(
            "submit",
            function (evento) {

                if (enviandoFormulario) {
                    evento.preventDefault();
                    return;
                }

                const dni =
                    campoDni
                        ? campoDni.value.trim()
                        : "";

                const celular =
                    campoCelular
                        ? campoCelular.value.trim()
                        : "";

                const fechaNacimiento =
                    campoFechaNacimiento
                        ? campoFechaNacimiento.value
                        : "";

                const correo =
                    campoCorreo
                        ? campoCorreo.value.trim()
                        : "";

                if (!/^[0-9]{8}$/.test(dni)) {
                    evento.preventDefault();

                    alert(
                        "El DNI debe contener exactamente 8 dígitos."
                    );

                    if (campoDni) {
                        campoDni.focus();
                    }

                    return;
                }

                if (
                    celular !== ""
                    && !/^[0-9]{9}$/.test(celular)
                ) {
                    evento.preventDefault();

                    alert(
                        "El celular debe contener exactamente 9 dígitos."
                    );

                    if (campoCelular) {
                        campoCelular.focus();
                    }

                    return;
                }

                if (
                    correo !== ""
                    && campoCorreo
                    && !campoCorreo.checkValidity()
                ) {
                    evento.preventDefault();

                    alert(
                        "Ingrese un correo electrónico válido."
                    );

                    campoCorreo.focus();
                    return;
                }

                if (fechaNacimiento !== "") {
                    const seleccionada =
                        new Date(
                            fechaNacimiento
                            + "T00:00:00"
                        );

                    const hoy = new Date();

                    hoy.setHours(
                        0,
                        0,
                        0,
                        0
                    );

                    if (
                        Number.isNaN(
                            seleccionada.getTime()
                        )
                    ) {
                        evento.preventDefault();

                        alert(
                            "La fecha de nacimiento no es válida."
                        );

                        return;
                    }

                    if (seleccionada > hoy) {
                        evento.preventDefault();

                        alert(
                            "La fecha de nacimiento no puede ser futura."
                        );

                        return;
                    }
                }

                if (
                    campoCarrera
                    && campoCarrera.value === ""
                ) {
                    evento.preventDefault();

                    alert(
                        "Seleccione una carrera."
                    );

                    campoCarrera.focus();
                    return;
                }

                apagarCamara();
                enviandoFormulario = true;

                if (botonGuardar) {
                    botonGuardar.disabled = true;
                    botonGuardar.innerHTML =
                        '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';
                }
            }
        );
    }
});

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>