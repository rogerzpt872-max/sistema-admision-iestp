<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carreras/guardar.php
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
        . "carreras/registrar.php"
    );
    exit();
}

$pdo = Conexion::obtener();

$tokenRecibido =
    (string) ($_POST["csrf_token"] ?? "");

$tokenSesion =
    (string) ($_SESSION["csrf_registrar_carrera"] ?? "");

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
        . "carreras/registrar.php"
    );
    exit();
}

function normalizarCampoCarrera(string $valor): string
{
    return preg_replace(
        '/\s+/u',
        ' ',
        trim($valor)
    ) ?? "";
}

$codigo = mb_strtoupper(
    normalizarCampoCarrera(
        (string) ($_POST["codigo"] ?? "")
    ),
    "UTF-8"
);

$nombre = normalizarCampoCarrera(
    (string) ($_POST["nombre"] ?? "")
);

$descripcion = normalizarCampoCarrera(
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

    $stmtDuplicado = $pdo->prepare(
        "SELECT
            codigo,
            nombre
         FROM carreras
         WHERE LOWER(codigo) = LOWER(?)
            OR LOWER(nombre) = LOWER(?)
         FOR UPDATE"
    );

    $stmtDuplicado->execute([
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
            "Ya existe una carrera con ese nombre."
        );
    }

    $stmtGuardar = $pdo->prepare(
        "INSERT INTO carreras
        (
            codigo,
            nombre,
            descripcion,
            color_carnet,
            vacantes,
            estado
        )
        VALUES
        (
            :codigo,
            :nombre,
            :descripcion,
            :color_carnet,
            :vacantes,
            :estado
        )"
    );

    $stmtGuardar->execute([
        ":codigo" => $codigo,
        ":nombre" => $nombre,
        ":descripcion" =>
            $descripcion !== ""
                ? $descripcion
                : null,
        ":color_carnet" => $colorCarnet,
        ":vacantes" => $vacantes,
        ":estado" => $estado
    ]);

    if ($stmtGuardar->rowCount() !== 1) {
        throw new Exception(
            "No fue posible registrar la carrera."
        );
    }

    $pdo->commit();

    $_SESSION["csrf_registrar_carrera"] =
        bin2hex(random_bytes(32));

    $_SESSION["mensaje"] =
        "Carrera registrada correctamente.";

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
        "Error al registrar carrera: "
        . $error->getMessage()
    );

    $_SESSION["error"] =
        $error instanceof PDOException
            ? "No se pudo registrar la carrera. Verifique los datos e intente nuevamente."
            : $error->getMessage();

    header(
        "Location: "
        . URL_BASE
        . "carreras/registrar.php"
    );
    exit();
}