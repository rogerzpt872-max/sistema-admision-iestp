<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carreras/actualizar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
soloAdministrador();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header(
        "Location: "
        . URL_BASE
        . "carreras/listar.php"
    );
    exit();
}

$pdo = Conexion::obtener();

$idCarrera = filter_input(
    INPUT_POST,
    "id_carrera",
    FILTER_VALIDATE_INT
);

if (!$idCarrera || $idCarrera <= 0) {
    $_SESSION["error"] =
        "La carrera seleccionada no es válida.";

    header(
        "Location: "
        . URL_BASE
        . "carreras/listar.php"
    );
    exit();
}

$tokenRecibido =
    (string) ($_POST["csrf_token"] ?? "");

$tokenSesion =
    (string) ($_SESSION["csrf_editar_carrera"] ?? "");

if (
    $tokenRecibido === ""
    || $tokenSesion === ""
    || !hash_equals($tokenSesion, $tokenRecibido)
) {
    $_SESSION["error"] =
        "La sesión del formulario venció. Recargue la página e intente nuevamente.";

    header(
        "Location: "
        . URL_BASE
        . "carreras/editar.php?id="
        . $idCarrera
    );
    exit();
}

function normalizarCampoCarreraActualizar(
    string $valor
): string {
    return preg_replace(
        '/\s+/u',
        ' ',
        trim($valor)
    ) ?? "";
}

$codigo = mb_strtoupper(
    normalizarCampoCarreraActualizar(
        (string) ($_POST["codigo"] ?? "")
    ),
    "UTF-8"
);

$nombre = normalizarCampoCarreraActualizar(
    (string) ($_POST["nombre"] ?? "")
);

$descripcion = normalizarCampoCarreraActualizar(
    (string) ($_POST["descripcion"] ?? "")
);

$colorCarnet = mb_strtoupper(trim((string) ($_POST["color_carnet"] ?? "#0D6EFD")));

$vacantes = filter_input(
    INPUT_POST,
    "vacantes",
    FILTER_VALIDATE_INT
);

$estado = filter_input(
    INPUT_POST,
    "estado",
    FILTER_VALIDATE_INT
);

try {

    if (
        !preg_match(
            '/^[A-Z0-9._-]{2,10}$/',
            $codigo
        )
    ) {
        throw new Exception(
            "El código debe tener entre 2 y 10 caracteres y solo puede contener letras, números, punto, guion o guion bajo."
        );
    }

    if (
        mb_strlen($nombre) < 3
        || mb_strlen($nombre) > 150
    ) {
        throw new Exception(
            "El nombre de la carrera debe tener entre 3 y 150 caracteres."
        );
    }

    if (mb_strlen($descripcion) > 500) {
        throw new Exception(
            "La descripción no puede superar los 500 caracteres."
        );
    }

    if (!preg_match('/^#[0-9A-F]{6}$/', $colorCarnet)) {
        throw new Exception("El color del carnet no es válido.");
    }

    if (
        $vacantes === false
        || $vacantes < 1
        || $vacantes > 999
    ) {
        throw new Exception(
            "Las vacantes deben estar entre 1 y 999."
        );
    }

    if (
        $estado === false
        || !in_array($estado, [0, 1], true)
    ) {
        throw new Exception(
            "El estado seleccionado no es válido."
        );
    }

    $pdo->beginTransaction();

    $stmtCarrera = $pdo->prepare(
        "SELECT
            id_carrera,
            vacantes,
            estado
         FROM carreras
         WHERE id_carrera = ?
         FOR UPDATE"
    );

    $stmtCarrera->execute([
        $idCarrera
    ]);

    $carreraActual = $stmtCarrera->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$carreraActual) {
        throw new Exception(
            "La carrera no existe."
        );
    }

    $stmtDuplicado = $pdo->prepare(
        "SELECT
            codigo,
            nombre
         FROM carreras
         WHERE id_carrera <> ?
           AND (
                LOWER(codigo) = LOWER(?)
                OR LOWER(nombre) = LOWER(?)
           )
         FOR UPDATE"
    );

    $stmtDuplicado->execute([
        $idCarrera,
        $codigo,
        $nombre
    ]);

    $duplicado = $stmtDuplicado->fetch(
        PDO::FETCH_ASSOC
    );

    if ($duplicado) {

        if (
            strcasecmp(
                (string) $duplicado["codigo"],
                $codigo
            ) === 0
        ) {
            throw new Exception(
                "El código de carrera ya existe."
            );
        }

        throw new Exception(
            "Ya existe otra carrera con ese nombre."
        );
    }

    $stmtPostulantes = $pdo->prepare(
        "SELECT COUNT(*)
         FROM postulantes
         WHERE id_carrera = ?"
    );

    $stmtPostulantes->execute([
        $idCarrera
    ]);

    $totalPostulantes =
        (int) $stmtPostulantes->fetchColumn();

    if ($vacantes < $totalPostulantes) {
        throw new Exception(
            "No puede reducir las vacantes por debajo del número de postulantes registrados: "
            . $totalPostulantes
            . "."
        );
    }

    if (
        $estado === 0
        && $totalPostulantes > 0
    ) {
        throw new Exception(
            "No puede desactivar una carrera que tiene postulantes registrados."
        );
    }

    $stmtActualizar = $pdo->prepare(
        "UPDATE carreras
         SET
            codigo = :codigo,
            nombre = :nombre,
            descripcion = :descripcion,
            color_carnet = :color_carnet,
            vacantes = :vacantes,
            estado = :estado
         WHERE id_carrera = :id_carrera"
    );

    $stmtActualizar->execute([
        ":codigo" => $codigo,
        ":nombre" => $nombre,
        ":descripcion" =>
            $descripcion !== ""
                ? $descripcion
                : null,
        ":color_carnet" => $colorCarnet,
        ":vacantes" => $vacantes,
        ":estado" => $estado,
        ":id_carrera" => $idCarrera
    ]);

    $pdo->commit();

    $_SESSION["csrf_editar_carrera"] =
        bin2hex(random_bytes(32));

    $_SESSION["mensaje"] =
        "Carrera actualizada correctamente.";

    header(
        "Location: "
        . URL_BASE
        . "carreras/listar.php"
    );
    exit();

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Error al actualizar carrera: "
        . $error->getMessage()
    );

    $_SESSION["error"] =
        $error instanceof PDOException
            ? "No se pudo actualizar la carrera. Verifique los datos e intente nuevamente."
            : $error->getMessage();

    header(
        "Location: "
        . URL_BASE
        . "carreras/editar.php?id="
        . $idCarrera
    );
    exit();
}