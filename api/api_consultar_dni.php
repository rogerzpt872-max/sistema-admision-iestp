<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: api/api_consultar_dni.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";

verificarSesion();

header("Content-Type: application/json; charset=utf-8");

$pdo = Conexion::obtener();

$dni = trim($_GET["dni"] ?? "");

if (!preg_match("/^[0-9]{8}$/", $dni)) {

    http_response_code(422);

    echo json_encode([
        "exito" => false,
        "mensaje" => "El DNI debe contener exactamente 8 dígitos."
    ]);

    exit();
}

$sql = "
    SELECT
        dni,
        apellido_paterno,
        apellido_materno,
        nombres,
        fecha_nacimiento,
        sexo
    FROM personas_demo
    WHERE dni = ?
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$dni]);

$persona = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$persona) {

    http_response_code(404);

    echo json_encode([
        "exito" => false,
        "mensaje" => "El DNI no se encuentra en la base de demostración."
    ]);

    exit();
}

echo json_encode(
    [
        "exito" => true,
        "dni" => $persona["dni"],
        "apellido_paterno" => $persona["apellido_paterno"],
        "apellido_materno" => $persona["apellido_materno"],
        "nombres" => $persona["nombres"],
        "fecha_nacimiento" => $persona["fecha_nacimiento"],
        "sexo" => $persona["sexo"]
    ],
    JSON_UNESCAPED_UNICODE
);

exit();