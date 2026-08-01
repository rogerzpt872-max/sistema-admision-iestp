<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: usuarios/cambiar_password.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/conexion.php";

soloAdministrador();

$pdo = Conexion::obtener();

$idUsuario = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idUsuario || $idUsuario <= 0) {
    $_SESSION["error"] = "El usuario seleccionado no es válido.";

    header(
        "Location: "
        . URL_BASE
        . "usuarios/listar.php"
    );

    exit();
}

try {
    $stmtUsuario = $pdo->prepare(
        "SELECT
            id_usuario,
            nombre_completo,
            usuario,
            password,
            estado
         FROM usuarios
         WHERE id_usuario = ?
         LIMIT 1"
    );

    $stmtUsuario->execute([
        $idUsuario
    ]);

    $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $error) {
    error_log(
        "Cambiar contraseña - cargar usuario: "
        . $error->getMessage()
    );

    $_SESSION["error"] =
        "No se pudo cargar la información del usuario.";

    header(
        "Location: "
        . URL_BASE
        . "usuarios/listar.php"
    );

    exit();
}

if (!$usuario) {
    $_SESSION["error"] = "El usuario no fue encontrado.";

    header(
        "Location: "
        . URL_BASE
        . "usuarios/listar.php"
    );

    exit();
}

if (empty($_SESSION["csrf_cambiar_password"])) {
    $_SESSION["csrf_cambiar_password"] =
        bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_cambiar_password"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {
        $tokenRecibido =
            (string) ($_POST["csrf_token"] ?? "");

        if (
            $tokenRecibido === ""
            || !hash_equals($csrfToken, $tokenRecibido)
        ) {
            throw new Exception(
                "La sesión del formulario venció. Recargue la página e intente nuevamente."
            );
        }

        $nueva =
            (string) ($_POST["nueva"] ?? "");

        $confirmar =
            (string) ($_POST["confirmar"] ?? "");

        if ($nueva === "" || $confirmar === "") {
            throw new Exception(
                "Complete los campos de contraseña."
            );
        }

        $longitud = strlen($nueva);

        if ($longitud < 8 || $longitud > 255) {
            throw new Exception(
                "La nueva contraseña debe tener entre 8 y 255 caracteres."
            );
        }

        if (
            !preg_match('/[A-Z]/', $nueva)
            || !preg_match('/[a-z]/', $nueva)
            || !preg_match('/[0-9]/', $nueva)
        ) {
            throw new Exception(
                "La contraseña debe incluir mayúscula, minúscula y número."
            );
        }

        if (
            str_contains($nueva, "\0")
            || str_contains($confirmar, "\0")
        ) {
            throw new Exception(
                "La contraseña contiene caracteres no permitidos."
            );
        }

        if ($nueva !== $confirmar) {
            throw new Exception(
                "Las contraseñas no coinciden."
            );
        }

        if (
            hash_equals(
                strtolower((string) $usuario["usuario"]),
                strtolower($nueva)
            )
        ) {
            throw new Exception(
                "La contraseña no puede ser igual al nombre de usuario."
            );
        }

        $passwordActual =
            (string) ($usuario["password"] ?? "");

        if (
            $passwordActual !== ""
            && password_verify(
                $nueva,
                $passwordActual
            )
        ) {
            throw new Exception(
                "La nueva contraseña no puede ser igual a la contraseña actual."
            );
        }

        $passwordHash = password_hash(
            $nueva,
            PASSWORD_DEFAULT
        );

        if ($passwordHash === false) {
            throw new Exception(
                "No se pudo proteger la contraseña."
            );
        }

        $pdo->beginTransaction();

        $stmtActualizar = $pdo->prepare(
            "UPDATE usuarios
             SET
                password = ?,
                intentos_fallidos = 0,
                bloqueado_hasta = NULL
             WHERE id_usuario = ?"
        );

        $stmtActualizar->execute([
            $passwordHash,
            $idUsuario
        ]);

        if ($stmtActualizar->rowCount() < 1) {
            throw new Exception(
                "No se pudo actualizar la contraseña."
            );
        }

        $pdo->commit();

        $_SESSION["csrf_cambiar_password"] =
            bin2hex(random_bytes(32));

        $_SESSION["mensaje"] =
            "Contraseña actualizada correctamente para "
            . $usuario["nombre_completo"]
            . ".";

        header(
            "Location: "
            . URL_BASE
            . "usuarios/listar.php"
        );

        exit();

    } catch (Throwable $error) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            "Cambiar contraseña: "
            . $error->getMessage()
        );

        $_SESSION["error"] =
            $error instanceof PDOException
                ? "No se pudo actualizar la contraseña. Intente nuevamente."
                : $error->getMessage();
    }
}

$tituloPagina = "Cambiar Contraseña";

require __DIR__ . "/../includes/header.php";

?>

<div class="card shadow">

    <div class="card-header bg-primary text-white">

        <h3 class="mb-0">

            <i class="fa-solid fa-key"></i>

            Cambiar contraseña

        </h3>

    </div>

    <div class="card-body">

        <div class="alert alert-info">

            <strong>Usuario:</strong>

            <?= htmlspecialchars(
                (string) $usuario["nombre_completo"],
                ENT_QUOTES,
                "UTF-8"
            ) ?>

            <br>

            <strong>Nombre de acceso:</strong>

            <code>
                <?= htmlspecialchars(
                    (string) $usuario["usuario"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </code>

        </div>

        <form
            method="POST"
            id="formCambiarPassword"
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

            <div class="row justify-content-center">

                <div class="col-lg-6">

                    <div class="mb-3">

                        <label
                            for="nueva"
                            class="form-label"
                        >
                            Nueva contraseña
                        </label>

                        <div class="input-group">

                            <input
                                class="form-control"
                                type="password"
                                name="nueva"
                                id="nueva"
                                minlength="8"
                                maxlength="255"
                                autocomplete="new-password"
                                aria-describedby="ayudaPassword fuerzaPassword"
                                required
                            >

                            <button
                                class="btn btn-outline-secondary"
                                type="button"
                                id="generarPassword"
                                title="Generar contraseña segura"
                                aria-label="Generar contraseña segura"
                            >
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                            </button>

                            <button
                                class="btn btn-outline-secondary"
                                type="button"
                                id="mostrarPassword"
                                title="Mostrar u ocultar contraseña"
                                aria-label="Mostrar u ocultar contraseña"
                            >
                                <i
                                    class="fa-solid fa-eye"
                                    id="iconoPassword"
                                ></i>
                            </button>

                        </div>

                        <div
                            id="ayudaPassword"
                            class="form-text"
                        >
                            Use al menos 8 caracteres, con mayúscula, minúscula y número. No use el nombre de usuario ni la contraseña actual.
                        </div>

                        <div
                            id="fuerzaPassword"
                            class="mt-2"
                            aria-live="polite"
                        ></div>

                    </div>

                    <div class="mb-4">

                        <label
                            for="confirmar"
                            class="form-label"
                        >
                            Confirmar contraseña
                        </label>

                        <input
                            class="form-control"
                            type="password"
                            name="confirmar"
                            id="confirmar"
                            minlength="8"
                            maxlength="255"
                            autocomplete="new-password"
                            required
                        >

                    </div>

                    <div class="text-center">

                        <button
                            type="submit"
                            class="btn btn-success"
                            id="btnGuardarPassword"
                        >
                            <i class="fa-solid fa-floppy-disk"></i>
                            Guardar contraseña
                        </button>

                        <a
                            class="btn btn-secondary"
                            href="<?= URL_BASE ?>usuarios/listar.php"
                        >
                            <i class="fa-solid fa-xmark"></i>
                            Cancelar
                        </a>

                    </div>

                </div>

            </div>

        </form>

    </div>

</div>

<script>

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const formulario =
            document.getElementById(
                "formCambiarPassword"
            );

        const campoNueva =
            document.getElementById("nueva");

        const campoConfirmar =
            document.getElementById("confirmar");

        const botonMostrar =
            document.getElementById(
                "mostrarPassword"
            );

        const botonGenerar =
            document.getElementById(
                "generarPassword"
            );

        const iconoPassword =
            document.getElementById(
                "iconoPassword"
            );

        const fuerzaPassword =
            document.getElementById(
                "fuerzaPassword"
            );

        const botonEnviar =
            document.getElementById(
                "btnGuardarPassword"
            );

        let formularioEnviado = false;

        function evaluarFortaleza(password) {

            let puntos = 0;

            if (password.length >= 8) {
                puntos++;
            }

            if (/[A-Z]/.test(password)) {
                puntos++;
            }

            if (/[a-z]/.test(password)) {
                puntos++;
            }

            if (/[0-9]/.test(password)) {
                puntos++;
            }

            if (/[^A-Za-z0-9]/.test(password)) {
                puntos++;
            }

            return puntos;
        }

        function actualizarFortaleza() {

            if (!campoNueva || !fuerzaPassword) {
                return;
            }

            const password = campoNueva.value;

            if (password === "") {
                fuerzaPassword.innerHTML = "";
                return;
            }

            const puntos =
                evaluarFortaleza(password);

            let texto = "Débil";
            let clase = "bg-danger";
            let porcentaje = 25;

            if (puntos >= 5) {
                texto = "Muy segura";
                clase = "bg-success";
                porcentaje = 100;
            } else if (puntos === 4) {
                texto = "Segura";
                clase = "bg-success";
                porcentaje = 80;
            } else if (puntos === 3) {
                texto = "Media";
                clase = "bg-warning";
                porcentaje = 60;
            } else if (puntos === 2) {
                texto = "Baja";
                clase = "bg-warning";
                porcentaje = 40;
            }

            fuerzaPassword.innerHTML =
                '<div class="progress" style="height:8px;">'
                + '<div class="progress-bar '
                + clase
                + '" role="progressbar" style="width:'
                + porcentaje
                + '%"></div>'
                + '</div>'
                + '<small class="d-block mt-1">'
                + texto
                + '</small>';
        }

        function generarPasswordSeguro() {

            const mayusculas =
                "ABCDEFGHJKLMNPQRSTUVWXYZ";

            const minusculas =
                "abcdefghijkmnopqrstuvwxyz";

            const numeros =
                "23456789";

            const simbolos =
                "@#$%*-_";

            const todos =
                mayusculas
                + minusculas
                + numeros
                + simbolos;

            const aleatorio = function (texto) {

                const valores =
                    new Uint32Array(1);

                window.crypto.getRandomValues(
                    valores
                );

                return texto[
                    valores[0] % texto.length
                ];
            };

            let password =
                aleatorio(mayusculas)
                + aleatorio(minusculas)
                + aleatorio(numeros)
                + aleatorio(simbolos);

            while (password.length < 12) {
                password += aleatorio(todos);
            }

            return password
                .split("")
                .sort(function () {

                    const valores =
                        new Uint32Array(1);

                    window.crypto.getRandomValues(
                        valores
                    );

                    return (
                        valores[0] % 3
                    ) - 1;
                })
                .join("");
        }

        if (
            botonMostrar
            && campoNueva
            && campoConfirmar
            && iconoPassword
        ) {

            botonMostrar.addEventListener(
                "click",
                function () {

                    const mostrar =
                        campoNueva.type
                        ===
                        "password";

                    campoNueva.type =
                        mostrar
                            ? "text"
                            : "password";

                    campoConfirmar.type =
                        mostrar
                            ? "text"
                            : "password";

                    iconoPassword.className =
                        mostrar
                            ? "fa-solid fa-eye-slash"
                            : "fa-solid fa-eye";

                    botonMostrar.setAttribute(
                        "aria-pressed",
                        mostrar
                            ? "true"
                            : "false"
                    );
                }
            );
        }

        if (
            botonGenerar
            && campoNueva
            && campoConfirmar
        ) {

            botonGenerar.addEventListener(
                "click",
                function () {

                    const password =
                        generarPasswordSeguro();

                    campoNueva.value = password;
                    campoConfirmar.value = password;

                    campoNueva.type = "text";
                    campoConfirmar.type = "text";

                    if (iconoPassword) {
                        iconoPassword.className =
                            "fa-solid fa-eye-slash";
                    }

                    actualizarFortaleza();

                    campoNueva.focus();
                    campoNueva.select();
                }
            );
        }

        if (campoNueva) {
            campoNueva.addEventListener(
                "input",
                actualizarFortaleza
            );
        }

        if (
            formulario
            && campoNueva
            && campoConfirmar
        ) {

            formulario.addEventListener(
                "submit",
                function (evento) {

                    if (formularioEnviado) {
                        evento.preventDefault();
                        return;
                    }

                    const nueva =
                        campoNueva.value;

                    const confirmar =
                        campoConfirmar.value;

                    if (
                        nueva.length < 8
                        || nueva.length > 255
                    ) {

                        evento.preventDefault();

                        alert(
                            "La nueva contraseña debe tener entre 8 y 255 caracteres."
                        );

                        campoNueva.focus();
                        return;
                    }

                    if (
                        !/[A-Z]/.test(nueva)
                        || !/[a-z]/.test(nueva)
                        || !/[0-9]/.test(nueva)
                    ) {

                        evento.preventDefault();

                        alert(
                            "La contraseña debe incluir mayúscula, minúscula y número."
                        );

                        campoNueva.focus();
                        return;
                    }

                    if (nueva !== confirmar) {

                        evento.preventDefault();

                        alert(
                            "Las contraseñas no coinciden."
                        );

                        campoConfirmar.focus();
                        return;
                    }

                    if (!formulario.checkValidity()) {

                        evento.preventDefault();

                        formulario.reportValidity();
                        return;
                    }

                    formularioEnviado = true;

                    if (botonEnviar) {

                        botonEnviar.disabled = true;

                        botonEnviar.setAttribute(
                            "aria-busy",
                            "true"
                        );

                        botonEnviar.innerHTML =
                            '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';
                    }
                }
            );
        }

        window.addEventListener(
            "pageshow",
            function () {

                formularioEnviado = false;

                if (botonEnviar) {

                    botonEnviar.disabled = false;

                    botonEnviar.removeAttribute(
                        "aria-busy"
                    );

                    botonEnviar.innerHTML =
                        '<i class="fa-solid fa-floppy-disk"></i> Guardar contraseña';
                }
            }
        );
    }
);

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>