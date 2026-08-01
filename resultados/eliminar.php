<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/eliminar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
soloAdministrador();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header(
        "Location: " .
        URL_BASE .
        "resultados/listar.php"
    );

    exit();
}

$idExamen = filter_input(
    INPUT_POST,
    "id_examen",
    FILTER_VALIDATE_INT
);

if (!$idExamen || $idExamen <= 0) {

    $_SESSION["error"] =
        "El resultado seleccionado no es válido.";

    header(
        "Location: " .
        URL_BASE .
        "resultados/listar.php"
    );

    exit();
}

$pdo = Conexion::obtener();

/*
|--------------------------------------------------------------------------
| Buscar el resultado y su postulante
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        e.id_examen,
        e.id_postulante,
        p.codigo_postulante,
        p.dni
    FROM examenes e
    INNER JOIN postulantes p
        ON e.id_postulante = p.id_postulante
    WHERE e.id_examen = ?
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$idExamen]);

$resultado = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resultado) {

    $_SESSION["error"] =
        "El resultado solicitado no existe.";

    header(
        "Location: " .
        URL_BASE .
        "resultados/listar.php"
    );

    exit();
}

try {

    $pdo->beginTransaction();

    /*
    |--------------------------------------------------------------------------
    | Eliminar el resultado
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "
        DELETE FROM examenes
        WHERE id_examen = ?
        "
    );

    $stmt->execute([$idExamen]);

    /*
    |--------------------------------------------------------------------------
    | Regresar el postulante al estado REGISTRADO
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "
        UPDATE postulantes
        SET estado_postulacion = 'REGISTRADO'
        WHERE id_postulante = ?
        "
    );

    $stmt->execute([
        $resultado["id_postulante"]
    ]);

    /*
    |--------------------------------------------------------------------------
    | Registrar la acción en auditoría
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "
        INSERT INTO auditoria
        (
            id_usuario,
            usuario,
            modulo,
            accion,
            detalle,
            direccion_ip,
            navegador
        )
        VALUES
        (
            ?,
            ?,
            'Resultados',
            'Eliminar resultado',
            ?,
            ?,
            ?
        )
        "
    );

    $detalle =
        "Se eliminó el resultado del postulante " .
        $resultado["codigo_postulante"] .
        " con DNI " .
        $resultado["dni"] . ".";

    $stmt->execute([
        $_SESSION["id_usuario"] ?? null,
        $_SESSION["usuario"] ?? null,
        $detalle,
        $_SERVER["REMOTE_ADDR"] ?? null,
        substr(
            $_SERVER["HTTP_USER_AGENT"] ?? "",
            0,
            255
        )
    ]);

    $pdo->commit();

    $_SESSION["mensaje"] =
        "Resultado eliminado correctamente. " .
        "El postulante volvió al estado REGISTRADO.";

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION["error"] =
        "No fue posible eliminar el resultado.";
}

header(
    "Location: " .
    URL_BASE .
    "resultados/listar.php"
);

exit();