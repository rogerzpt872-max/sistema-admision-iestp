<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/registrar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

if (empty($_SESSION["csrf_registrar_resultado"])) {
    $_SESSION["csrf_registrar_resultado"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_registrar_resultado"];

/*
|--------------------------------------------------------------------------
| Obtener postulantes sin examen registrado
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        p.id_postulante,
        p.codigo_postulante,
        p.dni,
        p.apellido_paterno,
        p.apellido_materno,
        p.nombres,
        c.nombre AS carrera
    FROM postulantes p
    INNER JOIN carreras c
        ON p.id_carrera = c.id_carrera
    LEFT JOIN examenes e
        ON p.id_postulante = e.id_postulante
    WHERE e.id_examen IS NULL
    ORDER BY
        p.apellido_paterno,
        p.apellido_materno,
        p.nombres
";

try {

    $postulantes = $pdo
        ->query($sql)
        ->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al cargar postulantes sin resultado: "
        . $error->getMessage()
    );

    $postulantes = [];

    $_SESSION["error"] =
        "No se pudieron cargar los postulantes disponibles.";
}

include __DIR__ . "/../includes/header.php";

?>

<div class="row justify-content-center">

    <div class="col-xl-9 col-lg-10">

        <div class="card shadow">

            <div class="card-header bg-primary text-white">

                <h4 class="mb-0">

                    <i class="fa-solid fa-file-circle-plus"></i>

                    Registrar Resultado del Examen

                </h4>

            </div>

            <div class="card-body">

                <?php if (!$postulantes) { ?>

                    <div class="alert alert-info">

                        <i class="fa-solid fa-circle-info"></i>

                        Todos los postulantes ya tienen un resultado
                        registrado o todavía no existen postulantes.

                    </div>

                    <a
                        href="<?= URL_BASE ?>resultados/listar.php"
                        class="btn btn-secondary">

                        <i class="fa-solid fa-arrow-left"></i>

                        Volver al listado

                    </a>

                <?php } else { ?>

                    <form
                        action="<?= URL_BASE ?>resultados/guardar.php"
                        method="POST"
                        id="formResultado"
                        autocomplete="off">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $csrfToken,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                        <div class="mb-3">

                            <label
                                for="id_postulante"
                                class="form-label">

                                Postulante

                            </label>

                            <select
                                name="id_postulante"
                                id="id_postulante"
                                class="form-select"
                                required>

                                <option value="">
                                    Seleccione un postulante
                                </option>

                                <?php foreach ($postulantes as $postulante) { ?>

                                    <option
                                        value="<?= (int) $postulante["id_postulante"] ?>"
                                        data-dni="<?= htmlspecialchars($postulante["dni"]) ?>"
                                        data-codigo="<?= htmlspecialchars($postulante["codigo_postulante"]) ?>"
                                        data-carrera="<?= htmlspecialchars($postulante["carrera"]) ?>">

                                        <?= htmlspecialchars(
                                            $postulante["codigo_postulante"] .
                                            " | " .
                                            $postulante["dni"] .
                                            " | " .
                                            $postulante["apellido_paterno"] .
                                            " " .
                                            $postulante["apellido_materno"] .
                                            ", " .
                                            $postulante["nombres"] .
                                            " | " .
                                            $postulante["carrera"]
                                        ) ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>

                        <div class="row">

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Código
                                </label>

                                <input
                                    type="text"
                                    id="codigoVista"
                                    class="form-control"
                                    readonly>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    DNI
                                </label>

                                <input
                                    type="text"
                                    id="dniVista"
                                    class="form-control"
                                    readonly>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Carrera
                                </label>

                                <input
                                    type="text"
                                    id="carreraVista"
                                    class="form-control"
                                    readonly>

                            </div>

                        </div>

                        <hr>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label
                                    for="puntaje"
                                    class="form-label">

                                    Puntaje obtenido

                                </label>

                                <input
                                    type="number"
                                    name="puntaje"
                                    id="puntaje"
                                    inputmode="decimal"
                                    class="form-control"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    placeholder="Ejemplo: 75.50"
                                    required>

                                <div class="form-text">

                                    Ingrese un valor entre 0 y 100.

                                </div>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label
                                    for="fecha_examen"
                                    class="form-label">

                                    Fecha del examen

                                </label>

                                <input
                                    type="date"
                                    name="fecha_examen"
                                    id="fecha_examen"
                                    class="form-control"
                                    value="<?= date("Y-m-d") ?>"
                                    max="<?= date("Y-m-d") ?>"
                                    required>

                            </div>

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label
                                    for="resultado"
                                    class="form-label">

                                    Resultado preliminar

                                </label>

                                <select
                                    name="resultado"
                                    id="resultado"
                                    class="form-select"
                                    required>

                                    <option value="PENDIENTE">
                                        PENDIENTE
                                    </option>

                                    <option value="APROBADO">
                                        APROBADO
                                    </option>

                                    <option value="DESAPROBADO">
                                        DESAPROBADO
                                    </option>

                                </select>

                                <div class="form-text">

                                    El resultado puede calcularse automáticamente
                                    según el puntaje mínimo configurado.

                                </div>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label
                                    for="calculoAutomatico"
                                    class="form-label">

                                    Cálculo automático

                                </label>

                                <div class="form-check form-switch mt-2">

                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="calculo_automatico"
                                        id="calculoAutomatico"
                                        value="1"
                                        checked>

                                    <label
                                        class="form-check-label"
                                        for="calculoAutomatico">

                                        Calcular resultado según el puntaje

                                    </label>

                                </div>

                            </div>

                        </div>

                        <div class="mb-3">

                            <label
                                for="observaciones"
                                class="form-label">

                                Observaciones

                            </label>

                            <textarea
                                name="observaciones"
                                id="observaciones"
                                spellcheck="true"
                                class="form-control"
                                rows="4"
                                maxlength="1000"
                                placeholder="Ingrese alguna observación opcional"></textarea>

                        </div>

                        <hr>

                        <div class="d-flex justify-content-end gap-2">

                            <a
                                href="<?= URL_BASE ?>resultados/listar.php"
                                class="btn btn-secondary">

                                <i class="fa-solid fa-arrow-left"></i>

                                Cancelar

                            </a>

                            <button
                                type="reset"
                                class="btn btn-warning"
                                id="btnLimpiar">

                                <i class="fa-solid fa-eraser"></i>

                                Limpiar

                            </button>

                            <button
                                type="submit"
                                class="btn btn-success"
                                id="btnGuardarResultado">

                                <i class="fa-solid fa-floppy-disk"></i>

                                Guardar Resultado

                            </button>

                        </div>

                    </form>

                <?php } ?>

            </div>

        </div>

    </div>

</div>

<script>

document.addEventListener("DOMContentLoaded", function () {

    const campoPostulante =
        document.getElementById("id_postulante");

    const campoCodigo =
        document.getElementById("codigoVista");

    const campoDni =
        document.getElementById("dniVista");

    const campoCarrera =
        document.getElementById("carreraVista");

    const campoPuntaje =
        document.getElementById("puntaje");

    const campoResultado =
        document.getElementById("resultado");

    const calculoAutomatico =
        document.getElementById("calculoAutomatico");

    const campoFecha =
        document.getElementById("fecha_examen");

    const campoObservaciones =
        document.getElementById("observaciones");

    const formulario =
        document.getElementById("formResultado");

    const botonLimpiar =
        document.getElementById("btnLimpiar");

    const botonGuardar =
        document.getElementById("btnGuardarResultado");

    const puntajeMinimo =
        <?= (float) PUNTAJE_MINIMO ?>;

    if (!formulario) {
        return;
    }

    function limpiarTexto(valor) {
        return valor
            .trim()
            .replace(/\s+/g, " ");
    }

    function mostrarAlerta(
        titulo,
        texto
    ) {
        if (
            typeof Swal !== "undefined"
            && Swal.fire
        ) {
            Swal.fire({
                icon: "warning",
                title: titulo,
                text: texto
            });

            return;
        }

        alert(titulo + "\n" + texto);
    }

    function actualizarDatosPostulante() {

        if (
            !campoPostulante
            || !campoCodigo
            || !campoDni
            || !campoCarrera
        ) {
            return;
        }

        const opcion =
            campoPostulante.options[
                campoPostulante.selectedIndex
            ];

        if (!opcion || !opcion.value) {

            campoCodigo.value = "";
            campoDni.value = "";
            campoCarrera.value = "";

            return;
        }

        campoCodigo.value =
            opcion.dataset.codigo || "";

        campoDni.value =
            opcion.dataset.dni || "";

        campoCarrera.value =
            opcion.dataset.carrera || "";
    }

    function calcularResultado() {

        if (
            !campoPuntaje
            || !campoResultado
            || !calculoAutomatico
        ) {
            return;
        }

        if (!calculoAutomatico.checked) {
            campoResultado.disabled = false;
            return;
        }

        campoResultado.disabled = true;

        const puntaje =
            Number.parseFloat(
                campoPuntaje.value
            );

        if (Number.isNaN(puntaje)) {

            campoResultado.value =
                "PENDIENTE";

            return;
        }

        campoResultado.value =
            puntaje >= puntajeMinimo
                ? "APROBADO"
                : "DESAPROBADO";
    }

    if (campoPostulante) {
        campoPostulante.addEventListener(
            "change",
            actualizarDatosPostulante
        );
    }

    if (campoPuntaje) {
        campoPuntaje.addEventListener(
            "input",
            function () {

                this.value =
                    this.value.replace(
                        /[^0-9.]/g,
                        ""
                    );

                const partes =
                    this.value.split(".");

                if (partes.length > 2) {
                    this.value =
                        partes.shift()
                        + "."
                        + partes.join("");
                }

                calcularResultado();
            }
        );
    }

    if (calculoAutomatico) {
        calculoAutomatico.addEventListener(
            "change",
            calcularResultado
        );
    }

    if (campoObservaciones) {
        campoObservaciones.addEventListener(
            "blur",
            function () {
                this.value =
                    limpiarTexto(this.value);
            }
        );
    }

    if (botonLimpiar) {
        botonLimpiar.addEventListener(
            "click",
            function () {

                setTimeout(function () {

                    if (campoCodigo) {
                        campoCodigo.value = "";
                    }

                    if (campoDni) {
                        campoDni.value = "";
                    }

                    if (campoCarrera) {
                        campoCarrera.value = "";
                    }

                    if (campoResultado) {
                        campoResultado.value =
                            "PENDIENTE";
                    }

                    if (calculoAutomatico) {
                        calculoAutomatico.checked =
                            true;
                    }

                    calcularResultado();

                }, 50);
            }
        );
    }

    formulario.addEventListener(
        "submit",
        function (evento) {

            const idPostulante =
                campoPostulante
                    ? campoPostulante.value
                    : "";

            const puntaje =
                campoPuntaje
                    ? Number.parseFloat(
                        campoPuntaje.value
                    )
                    : Number.NaN;

            if (!idPostulante) {

                evento.preventDefault();

                mostrarAlerta(
                    "Seleccione un postulante",
                    "Debe seleccionar al postulante evaluado."
                );

                if (campoPostulante) {
                    campoPostulante.focus();
                }

                return;
            }

            if (
                Number.isNaN(puntaje)
                || puntaje < 0
                || puntaje > 100
            ) {

                evento.preventDefault();

                mostrarAlerta(
                    "Puntaje inválido",
                    "El puntaje debe estar entre 0 y 100."
                );

                if (campoPuntaje) {
                    campoPuntaje.focus();
                }

                return;
            }

            if (
                campoFecha
                && campoFecha.value !== ""
            ) {
                const seleccionada =
                    new Date(
                        campoFecha.value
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

                if (seleccionada > hoy) {

                    evento.preventDefault();

                    mostrarAlerta(
                        "Fecha inválida",
                        "La fecha del examen no puede ser futura."
                    );

                    campoFecha.focus();

                    return;
                }
            }

            if (
                campoObservaciones
                && campoObservaciones.value.length > 1000
            ) {

                evento.preventDefault();

                mostrarAlerta(
                    "Observación demasiado larga",
                    "Las observaciones no pueden superar los 1000 caracteres."
                );

                campoObservaciones.focus();

                return;
            }

            if (
                campoResultado
                && campoResultado.disabled
            ) {
                campoResultado.disabled = false;
            }

            if (botonGuardar) {
                botonGuardar.disabled = true;
                botonGuardar.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';
            }
        }
    );

    actualizarDatosPostulante();
    calcularResultado();
});

</script>

<?php include __DIR__ . "/../includes/footer.php"; ?>