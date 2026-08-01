<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: usuarios/editar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/permisos.php";
require_once __DIR__ . "/../config/conexion.php";

soloAdministrador();

$pdo = Conexion::obtener();

if (empty($_SESSION["csrf_editar_usuario"])) {
    $_SESSION["csrf_editar_usuario"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_editar_usuario"];

$idUsuario = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idUsuario || $idUsuario <= 0) {

    $_SESSION["error"] =
        "El usuario seleccionado no es válido.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "usuarios/listar.php"
    );

    exit();
}

try {

    $stmtUsuario = $pdo->prepare(
        "SELECT
            u.id_usuario,
            u.id_rol AS id_rol,
            u.nombre_completo,
            u.usuario,
            u.password,
            u.correo,
            u.estado,
            r.nombre AS rol_actual
         FROM usuarios u
         INNER JOIN roles r
             ON r.id_rol = u.id_rol
         WHERE u.id_usuario = ?
         LIMIT 1"
    );

    $stmtUsuario->execute([
        $idUsuario
    ]);

    $usuarioActual = $stmtUsuario->fetch(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $error) {

    error_log(
        "Error al cargar usuario para editar: "
        . $error->getMessage()
    );

    $_SESSION["error"] =
        "No fue posible cargar los datos del usuario.";

    header(
        "Location: "
        . URL_BASE
        . "usuarios/listar.php"
    );

    exit();
}

if (!$usuarioActual) {

    $_SESSION["error"] =
        "El usuario no fue encontrado.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "usuarios/listar.php"
    );

    exit();
}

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

$nombre = (string) $usuarioActual["nombre_completo"];
$login = (string) $usuarioActual["usuario"];
$correo = (string) ($usuarioActual["correo"] ?? "");
$idRol = (int) $usuarioActual["id_rol"];
$estado = (int) $usuarioActual["estado"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        $tokenRecibido = (string) ($_POST["csrf_token"] ?? "");

        if (
            $tokenRecibido === ""
            || !hash_equals($csrfToken, $tokenRecibido)
        ) {
            throw new Exception(
                "La sesión del formulario venció. Recargue la página e intente nuevamente."
            );
        }

        $nombre = preg_replace(
            '/\s+/u',
            ' ',
            trim((string) ($_POST["nombre_completo"] ?? ""))
        ) ?? "";

        $login = mb_strtolower(
            trim((string) ($_POST["usuario"] ?? "")),
            "UTF-8"
        );

        $correo = mb_strtolower(
            trim((string) ($_POST["correo"] ?? "")),
            "UTF-8"
        );

        $password =
            $_POST["password"] ?? "";

        $confirmarPassword =
            $_POST["confirmar_password"] ?? "";

        $idRol = filter_input(
            INPUT_POST,
            "id_rol",
            FILTER_VALIDATE_INT
        );

        $estado =
            isset($_POST["estado"])
                ? 1
                : 0;

        if (
            $nombre === ""
            ||
            $login === ""
            ||
            !$idRol
        ) {

            throw new Exception(
                "Complete todos los campos obligatorios."
            );
        }

        if (
            mb_strlen($nombre) < 3
            ||
            mb_strlen($nombre) > 150
        ) {

            throw new Exception(
                "El nombre completo debe tener entre 3 y 150 caracteres."
            );
        }

        if (
            !preg_match(
                '/^[A-Za-z0-9._-]{4,50}$/',
                $login
            )
        ) {

            throw new Exception(
                "El usuario debe tener entre 4 y 50 caracteres y solo puede contener letras, números, punto, guion y guion bajo."
            );
        }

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

        $stmtDuplicado = $pdo->prepare(
            "SELECT COUNT(*)
             FROM usuarios
             WHERE LOWER(usuario) = LOWER(?)
               AND id_usuario <> ?"
        );

        $stmtDuplicado->execute([
            $login,
            $idUsuario
        ]);

        if (
            (int) $stmtDuplicado->fetchColumn()
            > 0
        ) {

            throw new Exception(
                "El nombre de usuario ya está registrado."
            );
        }

        if ($correo !== "") {

            $stmtCorreo = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM usuarios
                 WHERE LOWER(correo) = LOWER(?)
                   AND id_usuario <> ?"
            );

            $stmtCorreo->execute([
                $correo,
                $idUsuario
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

        $stmtRol = $pdo->prepare(
            "SELECT nombre
             FROM roles
             WHERE id_rol = ?
               AND estado = 1
             LIMIT 1"
        );

        $stmtRol->execute([
            $idRol
        ]);

        $nuevoRolNombre = $stmtRol->fetchColumn();

        if ($nuevoRolNombre === false) {
            throw new Exception(
                "El rol seleccionado no es válido."
            );
        }

        $nuevoRolNombre = (string) $nuevoRolNombre;

        $esUsuarioActual =
            $idUsuario
            ===
            (int) (
                $_SESSION["id_usuario"]
                ?? 0
            );

        if (
            $esUsuarioActual
            && $estado === 0
        ) {
            throw new Exception(
                "No puede desactivar su propia cuenta."
            );
        }

        $rolActualNombre = (string) ($usuarioActual["rol_actual"] ?? "");

        if (
            $rolActualNombre === "Administrador"
            && (
                $nuevoRolNombre !== "Administrador"
                || $estado === 0
            )
        ) {
            $stmtAdministradores = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM usuarios u
                 INNER JOIN roles r
                    ON r.id_rol = u.id_rol
                 WHERE r.nombre = 'Administrador'
                   AND u.estado = 1
                   AND u.id_usuario <> ?"
            );

            $stmtAdministradores->execute([
                $idUsuario
            ]);

            if ((int) $stmtAdministradores->fetchColumn() === 0) {
                throw new Exception(
                    "No puede quitar o desactivar al último administrador activo."
                );
            }
        }

        $cambiarPassword =
            $password !== ""
            ||
            $confirmarPassword !== "";

        if ($cambiarPassword) {

            if (
                strlen($password) < 8
                || strlen($password) > 255
            ) {
                throw new Exception(
                    "La nueva contraseña debe tener entre 8 y 255 caracteres."
                );
            }

            if (
                str_contains($password, "\0")
                || str_contains($confirmarPassword, "\0")
            ) {
                throw new Exception(
                    "La contraseña contiene caracteres no permitidos."
                );
            }

            if (
                $password
                !==
                $confirmarPassword
            ) {

                throw new Exception(
                    "Las contraseñas no coinciden."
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

            $passwordActual =
                (string) ($usuarioActual["password"] ?? "");

            if (
                $passwordActual !== ""
                && password_verify(
                    $password,
                    $passwordActual
                )
            ) {
                throw new Exception(
                    "La nueva contraseña no puede ser igual a la contraseña actual."
                );
            }
        }

        $pdo->beginTransaction();

        if ($cambiarPassword) {

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($passwordHash === false) {

                throw new Exception(
                    "No se pudo proteger la nueva contraseña."
                );
            }

            $sql = "UPDATE usuarios
                    SET
                        id_rol = :id_rol,
                        nombre_completo = :nombre_completo,
                        usuario = :usuario,
                        correo = :correo,
                        estado = :estado,
                        password = :password,
                        intentos_fallidos = 0,
                        bloqueado_hasta = NULL
                    WHERE id_usuario = :id_usuario";

            $stmtActualizar = $pdo->prepare($sql);

            $stmtActualizar->execute([
                ":id_rol" => $idRol,
                ":nombre_completo" => $nombre,
                ":usuario" => $login,
                ":correo" =>
                    $correo !== ""
                        ? $correo
                        : null,
                ":estado" => $estado,
                ":password" => $passwordHash,
                ":id_usuario" => $idUsuario
            ]);

        } else {

            $sql = "UPDATE usuarios
                    SET
                        id_rol = :id_rol,
                        nombre_completo = :nombre_completo,
                        usuario = :usuario,
                        correo = :correo,
                        estado = :estado
                    WHERE id_usuario = :id_usuario";

            $stmtActualizar = $pdo->prepare($sql);

            $stmtActualizar->execute([
                ":id_rol" => $idRol,
                ":nombre_completo" => $nombre,
                ":usuario" => $login,
                ":correo" =>
                    $correo !== ""
                        ? $correo
                        : null,
                ":estado" => $estado,
                ":id_usuario" => $idUsuario
            ]);
        }

        if ($stmtActualizar->rowCount() < 1) {

            $sinCambios =
                (int) $usuarioActual["id_rol"] === (int) $idRol
                && (string) $usuarioActual["nombre_completo"] === $nombre
                && (string) $usuarioActual["usuario"] === $login
                && (string) ($usuarioActual["correo"] ?? "") === $correo
                && (int) $usuarioActual["estado"] === $estado
                && !$cambiarPassword;

            if (!$sinCambios) {
                throw new Exception(
                    "No fue posible actualizar el usuario."
                );
            }
        }

        $pdo->commit();

        if ($esUsuarioActual) {

            $_SESSION["nombre"] = $nombre;
            $_SESSION["usuario"] = $login;
            $_SESSION["id_rol"] = $idRol;

            $_SESSION["rol"] = $nuevoRolNombre;

            $stmtPermisos = $pdo->prepare(
                "SELECT p.codigo
                 FROM permisos p
                 INNER JOIN rol_permisos rp
                    ON rp.id_permiso = p.id_permiso
                 WHERE rp.id_rol = ?
                 ORDER BY p.codigo"
            );

            $stmtPermisos->execute([
                $idRol
            ]);

            $_SESSION["permisos"] = $stmtPermisos->fetchAll(
                PDO::FETCH_COLUMN
            );
        }

        $_SESSION["csrf_editar_usuario"] =
            bin2hex(random_bytes(32));

        $_SESSION["mensaje"] =
            "Usuario actualizado correctamente.";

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
            "Error al editar usuario: "
            .
            $error->getMessage()
        );

        $_SESSION["error"] =
            $error instanceof PDOException
                ? "No se pudo actualizar el usuario. Verifique los datos e intente nuevamente."
                : $error->getMessage();
    }
}

$tituloPagina = "Editar Usuario";

require __DIR__ . "/../includes/header.php";

?>

<div class="card shadow">

    <div class="card-header bg-warning text-dark">

        <h3 class="mb-0">

            <i class="fa-solid fa-user-pen"></i>

            Editar Usuario

        </h3>

    </div>

    <div class="card-body">

        <?php if (empty($roles)): ?>

            <div class="alert alert-warning">

                <i class="fa-solid fa-triangle-exclamation"></i>

                No existen roles disponibles.

            </div>

        <?php endif; ?>

        <form
            method="POST"
            id="formEditarUsuario"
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
                        value="<?= htmlspecialchars($login, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >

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

                        Nueva contraseña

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
                        >

                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            id="generarPassword" title="Generar contraseña segura"><i class="fa-solid fa-wand-magic-sparkles"></i></button>

                        <button type="button" class="btn btn-outline-secondary" id="mostrarPassword"
                            title="Mostrar u ocultar contraseña"
                        >

                            <i
                                class="fa-solid fa-eye"
                                id="iconoPassword"
                            ></i>

                        </button>

                    </div>

                    <div class="form-text">

                        Déjela vacía para conservar la contraseña actual.

                    </div>

                </div>

                <div class="col-md-6 mb-3">

                    <label
                        for="confirmar_password"
                        class="form-label"
                    >

                        Confirmar nueva contraseña

                    </label>

                    <input
                        type="password"
                        name="confirmar_password"
                        id="confirmar_password"
                        class="form-control"
                        minlength="8"
                        maxlength="255"
                        autocomplete="new-password"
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
                    <?= $idUsuario
                        ===
                        (int) (
                            $_SESSION["id_usuario"]
                            ?? 0
                        )
                        ? "disabled"
                        : "" ?>
                >

                <label
                    class="form-check-label"
                    for="estado"
                >

                    Usuario activo

                </label>

                <?php if (
                    $idUsuario
                    ===
                    (int) (
                        $_SESSION["id_usuario"]
                        ?? 0
                    )
                ): ?>

                    <input
                        type="hidden"
                        name="estado"
                        value="1"
                    >

                    <div class="form-text">

                        No puede desactivar su propia cuenta.

                    </div>

                <?php endif; ?>

            </div>

            <div class="text-center">

                <button
                    type="submit"
                    class="btn btn-success"
                    <?= empty($roles)
                        ? "disabled"
                        : "" ?>
                >

                    <i class="fa-solid fa-floppy-disk"></i>

                    Actualizar usuario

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

document.addEventListener("DOMContentLoaded", function () {

    const formulario =
        document.getElementById("formEditarUsuario");

    const campoPassword =
        document.getElementById("password");

    const campoConfirmar =
        document.getElementById("confirmar_password");

    const botonMostrar =
        document.getElementById("mostrarPassword");

    const botonGenerar=document.getElementById('generarPassword');
    const campoRol = document.getElementById("id_rol");
    const descripcionRol = document.getElementById("descripcionRol");

    const descripcionesRoles = {
        "Administrador": "Acceso total al sistema.",
        "Secretaría": "Registro y edición de postulantes, carnets y constancias.",
        "Caja": "Gestión de pagos, recibos y comprobantes.",
        "Docente": "Registro y consulta de resultados y notas.",
        "Docente de Admisión": "Gestión amplia de postulantes, pagos, resultados, carnets y reportes, sin administración del sistema.",
        "Director": "Consulta de reportes, estadísticas y auditoría.",
        "Consulta": "Acceso institucional de solo lectura.",
        "Usuario": "Acceso personal del postulante."
    };

    function actualizarDescripcionRol() {
        if (!campoRol || !descripcionRol) {
            return;
        }

        const opcion = campoRol.options[campoRol.selectedIndex];
        const nombreRol = opcion ? opcion.textContent.trim() : "";

        descripcionRol.textContent =
            descripcionesRoles[nombreRol] ?? "";
    }

    if (campoRol) {
        campoRol.addEventListener(
            "change",
            actualizarDescripcionRol
        );

        actualizarDescripcionRol();
    }

    const iconoPassword =
        document.getElementById("iconoPassword");

    if (
        botonMostrar
        && campoPassword
        && campoConfirmar
        && iconoPassword
    ) {
        botonMostrar.addEventListener("click", function () {

            const mostrar =
                campoPassword.type === "password";

            campoPassword.type =
                mostrar ? "text" : "password";

            campoConfirmar.type =
                mostrar ? "text" : "password";

            iconoPassword.className =
                mostrar
                    ? "fa-solid fa-eye-slash"
                    : "fa-solid fa-eye";
        });
    }

    
    if(botonGenerar && campoPassword && campoConfirmar){
        botonGenerar.addEventListener("click",function(){
            const chars="ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#$%";
            let p="Aa1@";
            while(p.length<12){p+=chars[Math.floor(Math.random()*chars.length)];}
            campoPassword.value=p;
            campoConfirmar.value=p;
            campoPassword.type="text";
            campoConfirmar.type="text";
            if(iconoPassword){iconoPassword.className="fa-solid fa-eye-slash";}
        });
    }

    if (
        formulario
        && campoPassword
        && campoConfirmar
    ) {
        formulario.addEventListener("submit", function (evento) {

            const password = campoPassword.value;
            const confirmar = campoConfirmar.value;

            if (password !== "" || confirmar !== "") {

                if (
                    password.length < 8
                    || password.length > 255
                ) {
                    alert(
                        "La nueva contraseña debe tener entre 8 y 255 caracteres."
                    );

                    evento.preventDefault();
                    return;
                }

                if(password!=="" && (!/[A-Z]/.test(password)||!/[a-z]/.test(password)||!/[0-9]/.test(password))){
                    alert("La contraseña debe incluir mayúscula, minúscula y número.");
                    evento.preventDefault();
                    return;
                }

                if (password !== confirmar) {
                    alert("Las contraseñas no coinciden.");
                    evento.preventDefault();
                    return;
                }
            }

            if (!formulario.checkValidity()) {
                evento.preventDefault();
                formulario.reportValidity();
                return;
            }

            const botonEnviar =
                formulario.querySelector('button[type="submit"]');

            if (botonEnviar && !botonEnviar.disabled) {
                botonEnviar.disabled = true;
                botonEnviar.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Actualizando...';
            }
        });
    }
});

</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>