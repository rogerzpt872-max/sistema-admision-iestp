<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: usuarios/registrar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/conexion.php";

soloAdministrador();

$pdo = Conexion::obtener();

if (empty($_SESSION["csrf_usuarios_registrar"])) {
    $_SESSION["csrf_usuarios_registrar"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_usuarios_registrar"];

/*
|--------------------------------------------------------------------------
| Obtener roles permitidos
|--------------------------------------------------------------------------
*/

try {

    $roles = $pdo->query(
        "SELECT
            id_rol,
            nombre
         FROM roles
         WHERE estado = 1
         ORDER BY FIELD(nombre, 'Administrador', 'Secretaría', 'Caja', 'Docente', 'Docente de Admisión', 'Director', 'Consulta', 'Usuario'), nombre ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Error al cargar roles: "
        .
        $error->getMessage()
    );

    $roles = [];

    $_SESSION["error"] =
        "No se pudieron cargar los roles disponibles.";

}

/*
|--------------------------------------------------------------------------
| Valores conservados
|--------------------------------------------------------------------------
*/

$nombre = "";
$usuario = "";
$correo = "";
$idRol = "";
$estado = 1;

/*
|--------------------------------------------------------------------------
| Procesar formulario
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        $tokenRecibido = (string) ($_POST["csrf_token"] ?? "");

        if (
            $tokenRecibido === ""
            || !hash_equals($csrfToken, $tokenRecibido)
        ) {
            throw new Exception(
                "La sesión del formulario venció. Recargue la página e inténtelo nuevamente."
            );
        }

        $nombre = preg_replace(
            '/\s+/u',
            ' ',
            trim((string) ($_POST["nombre_completo"] ?? ""))
        ) ?? "";

        $usuario = mb_strtolower(trim((string) ($_POST["usuario"] ?? "")), "UTF-8");

        $correo = mb_strtolower(trim(
            (string) ($_POST["correo"] ?? "")
        ), "UTF-8");

        $password = (string) ($_POST["password"] ?? "");

        $confirmar = (string) ($_POST["confirmar_password"] ?? "");

        $idRol = filter_input(
            INPUT_POST,
            "id_rol",
            FILTER_VALIDATE_INT
        );

        $estado =
            isset($_POST["estado"])
                ? 1
                : 0;

        /*
        |--------------------------------------------------------------------------
        | Validar campos obligatorios
        |--------------------------------------------------------------------------
        */

        if (
            $nombre === ""
            ||
            $usuario === ""
            ||
            $password === ""
            ||
            $confirmar === ""
            ||
            !$idRol
        ) {

            throw new Exception(
                "Complete todos los campos obligatorios."
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validar nombre
        |--------------------------------------------------------------------------
        */

        if (
            mb_strlen($nombre) < 3
            ||
            mb_strlen($nombre) > 150
        ) {

            throw new Exception(
                "El nombre completo debe tener entre 3 y 150 caracteres."
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validar usuario
        |--------------------------------------------------------------------------
        */

        if (
            !preg_match(
                '/^[A-Za-z0-9._-]{4,50}$/',
                $usuario
            )
        ) {

            throw new Exception(
                "El usuario debe tener entre 4 y 50 caracteres y solo puede contener letras, números, punto, guion y guion bajo."
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validar correo
        |--------------------------------------------------------------------------
        */

        if (
            $correo !== ""
            &&
            !filter_var(
                $correo,
                FILTER_VALIDATE_EMAIL
            )
        ) {

            throw new Exception(
                "El correo electrónico no es válido."
            );

        }

        if (mb_strlen($correo) > 150) {

            throw new Exception(
                "El correo electrónico es demasiado largo."
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validar contraseña
        |--------------------------------------------------------------------------
        */

        if (strlen($password) < 8) {

            throw new Exception(
                "La contraseña debe tener al menos 8 caracteres."
            );

        }

        if (
            !preg_match('/[A-Z]/', $password)
            || !preg_match('/[a-z]/', $password)
            || !preg_match('/[0-9]/', $password)
        ) {

            throw new Exception(
                "La contraseña debe incluir mayúscula, minúscula y número."
            );

        }

        if (strlen($password) > 255 || str_contains($password, "\0")) {

            throw new Exception(
                "La contraseña contiene un valor no permitido o es demasiado larga."
            );

        }

        if ($password !== $confirmar) {

            throw new Exception(
                "Las contraseñas no coinciden."
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Verificar usuario duplicado
        |--------------------------------------------------------------------------
        */

        $stmtUsuario = $pdo->prepare(
            "SELECT COUNT(*)
             FROM usuarios
             WHERE LOWER(usuario) = LOWER(?)"
        );

        $stmtUsuario->execute([
            $usuario
        ]);

        if (
            (int) $stmtUsuario->fetchColumn()
            > 0
        ) {

            throw new Exception(
                "El nombre de usuario ya está registrado."
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Verificar correo duplicado
        |--------------------------------------------------------------------------
        */

        if ($correo !== "") {

            $stmtCorreo = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM usuarios
                 WHERE LOWER(correo) = LOWER(?)"
            );

            $stmtCorreo->execute([
                $correo
            ]);

            if (
                (int) $stmtCorreo->fetchColumn()
                > 0
            ) {

                throw new Exception(
                    "El correo electrónico ya está registrado."
                );

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Verificar rol válido
        |--------------------------------------------------------------------------
        */

        $stmtRol = $pdo->prepare(
            "SELECT COUNT(*)
             FROM roles
             WHERE id_rol = ?
               AND estado = 1"
        );

        $stmtRol->execute([
            $idRol
        ]);

        if (
            (int) $stmtRol->fetchColumn()
            === 0
        ) {

            throw new Exception(
                "El rol seleccionado no es válido."
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Crear hash de contraseña
        |--------------------------------------------------------------------------
        */

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        if ($passwordHash === false) {

            throw new Exception(
                "No se pudo proteger la contraseña."
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Registrar usuario
        |--------------------------------------------------------------------------
        */

        $pdo->beginTransaction();

        $sql = "INSERT INTO usuarios
                (
                    id_rol,
                    nombre_completo,
                    usuario,
                    password,
                    correo,
                    estado,
                    intentos_fallidos,
                    bloqueado_hasta
                )
                VALUES
                (
                    :id_rol,
                    :nombre_completo,
                    :usuario,
                    :password,
                    :correo,
                    :estado,
                    0,
                    NULL
                )";

        $stmtInsertar = $pdo->prepare($sql);

        $stmtInsertar->execute([
            ":id_rol" => $idRol,
            ":nombre_completo" => $nombre,
            ":usuario" => $usuario,
            ":password" => $passwordHash,
            ":correo" =>
                $correo !== ""
                    ? $correo
                    : null,
            ":estado" => $estado
        ]);

        $pdo->commit();

        $_SESSION["csrf_usuarios_registrar"] = bin2hex(random_bytes(32));

        $_SESSION["mensaje"] =
            "Usuario registrado correctamente.";

        header(
            "Location: "
            .
            URL_BASE
            .
            "usuarios/listar.php"
        );

        exit();

    } catch (Throwable $error) {

        if ($pdo->inTransaction()) {

            $pdo->rollBack();

        }

        error_log(
            "Error al registrar usuario: "
            .
            $error->getMessage()
        );

        if ($error instanceof PDOException) {

            $_SESSION["error"] =
                $error->getCode() === "23000"
                    ? "No se pudo registrar porque el usuario o correo ya existe."
                    : "No se pudo registrar el usuario. Revise la base de datos e inténtelo nuevamente.";

        } else {

            $_SESSION["error"] = $error->getMessage();

        }

    }

}

$tituloPagina = "Registrar Usuario";

require __DIR__ . "/../includes/header.php";

?>

<div class="card shadow">

    <div class="card-header bg-success text-white">

        <h3 class="mb-0">

            <i class="fa-solid fa-user-plus"></i>

            Registrar Usuario

        </h3>

    </div>

    <div class="card-body">

        <?php if (empty($roles)): ?>

            <div class="alert alert-warning">

                <i class="fa-solid fa-triangle-exclamation"></i>

                No existen roles disponibles para registrar usuarios.

            </div>

        <?php endif; ?>

        <form
            method="POST"
            id="formUsuario"
            autocomplete="off"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>"
            >

            <div class="row">

                <div class="col-md-6 mb-3">

                    <label
                        for="nombre_completo"
                        class="form-label"
                    >

                        Nombre completo

                    </label>

                    <input
                        type="text"
                        name="nombre_completo"
                        id="nombre_completo"
                        class="form-control"
                        autocomplete="name"
                        maxlength="150"
                        value="<?= htmlspecialchars($nombre, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >

                </div>

                <div class="col-md-6 mb-3">

                    <label
                        for="usuario"
                        class="form-label"
                    >

                        Usuario

                    </label>

                    <input
                        type="text"
                        name="usuario"
                        id="usuario"
                        class="form-control"
                        autocomplete="username"
                        maxlength="50"
                        pattern="[A-Za-z0-9._-]{4,50}"
                        value="<?= htmlspecialchars($usuario, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >

                    <div class="form-text">

                        Mínimo 4 caracteres. Puede usar letras,
                        números, punto, guion y guion bajo.

                    </div>

                    <div
                        id="ayudaPassword"
                        class="form-text"
                    >
                        Mínimo 8 caracteres, con mayúscula, minúscula y número.
                    </div>

                    <div
                        id="fuerzaPassword"
                        class="mt-2"
                        aria-live="polite"
                    ></div>

                </div>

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
                        autocomplete="email"
                        maxlength="150"
                        value="<?= htmlspecialchars($correo, ENT_QUOTES, "UTF-8") ?>"
                    >

                </div>

                <div class="col-md-6 mb-3">

                    <label
                        for="id_rol"
                        class="form-label"
                    >

                        Rol

                    </label>

                    <select
                        name="id_rol"
                        id="id_rol"
                        class="form-select"
                        required
                        <?= empty($roles)
                            ? "disabled"
                            : "" ?>
                    >

                        <option value="">

                            Seleccione

                        </option>

                        <?php foreach ($roles as $rol): ?>

                            <option
                                value="<?= (int) $rol["id_rol"] ?>"
                                <?= (int) $idRol
                                    === (int) $rol["id_rol"]
                                    ? "selected"
                                    : "" ?>
                            >

                                <?= htmlspecialchars(
                                    $rol["nombre"]
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <div
                        id="descripcionRol"
                        class="form-text"
                        aria-live="polite"
                    ></div>

                </div>

                <div class="col-md-6 mb-3">

                    <label
                        for="password"
                        class="form-label"
                    >

                        Contraseña

                    </label>

                    <div class="input-group">

                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            minlength="8"
                            maxlength="255"
                            autocomplete="new-password"
                            aria-describedby="ayudaPassword fuerzaPassword"
                            required
                        >

                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            id="generarPassword"
                            title="Generar contraseña segura"
                            aria-label="Generar contraseña segura"
                        >
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </button>

                        <button
                            type="button"
                            class="btn btn-outline-secondary"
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

                </div>

                <div class="col-md-6 mb-3">

                    <label
                        for="confirmar_password"
                        class="form-label"
                    >

                        Confirmar contraseña

                    </label>

                    <input
                        type="password"
                        name="confirmar_password"
                        id="confirmar_password"
                        class="form-control"
                        minlength="8"
                        maxlength="255"
                        autocomplete="new-password"
                        required
                    >

                </div>

            </div>

            <div class="form-check form-switch mb-4">

                <input
                    class="form-check-input"
                    type="checkbox"
                    name="estado"
                    id="estado"
                    <?= $estado === 1
                        ? "checked"
                        : "" ?>
                >

                <label
                    class="form-check-label"
                    for="estado"
                >

                    Usuario activo

                </label>

            </div>

            <div class="text-center">

                <button
                    type="submit"
                    class="btn btn-success"
                    id="btnGuardarUsuario"
                    <?= empty($roles)
                        ? "disabled"
                        : "" ?>
                >

                    <i class="fa-solid fa-floppy-disk"></i>

                    Guardar usuario

                </button>

                <a
                    class="btn btn-secondary"
                    href="<?= URL_BASE ?>usuarios/listar.php"
                >

                    <i class="fa-solid fa-xmark"></i>

                    Cancelar

                </a>

            </div>

        </form>

    </div>

</div>

<script>

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const formulario =
            document.getElementById("formUsuario");

        const campoNombre =
            document.getElementById("nombre_completo");

        const campoUsuario =
            document.getElementById("usuario");

        const campoCorreo =
            document.getElementById("correo");

        const campoPassword =
            document.getElementById("password");

        const campoConfirmar =
            document.getElementById("confirmar_password");

        const botonMostrar =
            document.getElementById("mostrarPassword");

        const botonGenerar =
            document.getElementById("generarPassword");

        const iconoPassword =
            document.getElementById("iconoPassword");

        const fuerzaPassword =
            document.getElementById("fuerzaPassword");

        const campoRol =
            document.getElementById("id_rol");

        const descripcionRol =
            document.getElementById("descripcionRol");

        const botonEnviar =
            document.getElementById("btnGuardarUsuario");

        let formularioEnviado = false;

        const descripcionesRoles = {
            "Administrador":
                "Acceso total al sistema.",
            "Secretaría":
                "Registro y edición de postulantes, carnets y constancias.",
            "Caja":
                "Gestión de pagos, recibos y comprobantes.",
            "Docente":
                "Registro y consulta de resultados y notas.",
            "Docente de Admisión":
                "Gestión amplia de postulantes, pagos, resultados, carnets y reportes, sin administración del sistema.",
            "Director":
                "Consulta de reportes, estadísticas y auditoría.",
            "Consulta":
                "Acceso institucional de solo lectura.",
            "Usuario":
                "Acceso personal del postulante."
        };

        function normalizarEspacios(valor) {
            return String(valor ?? "")
                .trim()
                .replace(/\s+/g, " ");
        }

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

            if (!campoPassword || !fuerzaPassword) {
                return;
            }

            const valor = campoPassword.value;

            if (valor === "") {
                fuerzaPassword.innerHTML = "";
                return;
            }

            const puntos =
                evaluarFortaleza(valor);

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

            let resultado =
                mayusculas[
                    Math.floor(
                        Math.random()
                        * mayusculas.length
                    )
                ]
                + minusculas[
                    Math.floor(
                        Math.random()
                        * minusculas.length
                    )
                ]
                + numeros[
                    Math.floor(
                        Math.random()
                        * numeros.length
                    )
                ]
                + simbolos[
                    Math.floor(
                        Math.random()
                        * simbolos.length
                    )
                ];

            while (resultado.length < 12) {
                resultado +=
                    todos[
                        Math.floor(
                            Math.random()
                            * todos.length
                        )
                    ];
            }

            return resultado
                .split("")
                .sort(function () {
                    return Math.random() - 0.5;
                })
                .join("");
        }

        function actualizarDescripcionRol() {

            if (!campoRol || !descripcionRol) {
                return;
            }

            const opcion =
                campoRol.options[
                    campoRol.selectedIndex
                ];

            const nombreRol =
                opcion
                    ? opcion.textContent.trim()
                    : "";

            descripcionRol.textContent =
                descripcionesRoles[nombreRol]
                ?? "";
        }

        if (campoNombre) {
            campoNombre.addEventListener(
                "blur",
                function () {
                    this.value =
                        normalizarEspacios(
                            this.value
                        );
                }
            );
        }

        if (campoUsuario) {
            campoUsuario.addEventListener(
                "input",
                function () {
                    this.value =
                        this.value
                            .toLowerCase()
                            .replace(
                                /[^a-z0-9._-]/g,
                                ""
                            )
                            .slice(0, 50);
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

        if (
            botonMostrar
            && campoPassword
            && campoConfirmar
            && iconoPassword
        ) {

            botonMostrar.addEventListener(
                "click",
                function () {

                    const mostrar =
                        campoPassword.type
                        ===
                        "password";

                    campoPassword.type =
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
            && campoPassword
            && campoConfirmar
        ) {

            botonGenerar.addEventListener(
                "click",
                function () {

                    const password =
                        generarPasswordSeguro();

                    campoPassword.value =
                        password;

                    campoConfirmar.value =
                        password;

                    campoPassword.type =
                        "text";

                    campoConfirmar.type =
                        "text";

                    if (iconoPassword) {
                        iconoPassword.className =
                            "fa-solid fa-eye-slash";
                    }

                    actualizarFortaleza();

                    campoPassword.focus();
                    campoPassword.select();
                }
            );
        }

        if (campoPassword) {
            campoPassword.addEventListener(
                "input",
                actualizarFortaleza
            );
        }

        if (campoRol) {
            campoRol.addEventListener(
                "change",
                actualizarDescripcionRol
            );

            actualizarDescripcionRol();
        }

        if (
            formulario
            && campoPassword
            && campoConfirmar
        ) {

            formulario.addEventListener(
                "submit",
                function (evento) {

                    if (formularioEnviado) {
                        evento.preventDefault();
                        return;
                    }

                    if (
                        campoPassword.value.length
                        < 8
                    ) {

                        evento.preventDefault();

                        alert(
                            "La contraseña debe tener al menos 8 caracteres."
                        );

                        campoPassword.focus();
                        return;
                    }

                    if (
                        !/[A-Z]/.test(
                            campoPassword.value
                        )
                        || !/[a-z]/.test(
                            campoPassword.value
                        )
                        || !/[0-9]/.test(
                            campoPassword.value
                        )
                    ) {

                        evento.preventDefault();

                        alert(
                            "La contraseña debe incluir mayúscula, minúscula y número."
                        );

                        campoPassword.focus();
                        return;
                    }

                    if (
                        campoPassword.value
                        !==
                        campoConfirmar.value
                    ) {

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
                        '<i class="fa-solid fa-floppy-disk"></i> Guardar usuario';
                }
            }
        );
    }
);

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>