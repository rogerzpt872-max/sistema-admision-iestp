<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/auditoria.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/conexion.php";
require_once __DIR__ . "/seguridad.php";

/**
 * Registra una acción usando la estructura actual de la tabla auditoria:
 * id_usuario, usuario, modulo, accion, detalle,
 * direccion_ip, navegador y fecha.
 */
function registrarAuditoria(
    string $accion,
    string $modulo,
    string $detalle,
    ?int $idRegistro = null,
    ?array $datosAnteriores = null,
    ?array $datosNuevos = null
): void {

    try {

        if (configuracionSeguridad()["auditoria_activa"] !== 1) {
            return;
        }

        $pdo = Conexion::obtener();

        $idUsuario =
            isset($_SESSION["id_usuario"])
                ? (int) $_SESSION["id_usuario"]
                : null;

        $usuario = trim(
            (string) (
                $_SESSION["usuario"]
                ?? "SISTEMA"
            )
        );

        $detalleCompleto =
            normalizarTextoAuditoria(
                $detalle,
                3000
            );

        if ($idRegistro !== null && $idRegistro > 0) {
            $detalleCompleto .=
                " | Registro ID: "
                . $idRegistro;
        }

        if ($datosAnteriores !== null) {
            $detalleCompleto .=
                " | Antes: "
                . convertirJsonAuditoria(
                    $datosAnteriores
                );
        }

        if ($datosNuevos !== null) {
            $detalleCompleto .=
                " | Después: "
                . convertirJsonAuditoria(
                    $datosNuevos
                );
        }

        $detalleCompleto =
            mb_substr(
                $detalleCompleto,
                0,
                65000,
                "UTF-8"
            );

        $sql = "INSERT INTO auditoria
                (
                    id_usuario,
                    usuario,
                    modulo,
                    accion,
                    detalle,
                    direccion_ip,
                    navegador,
                    fecha
                )
                VALUES
                (
                    :id_usuario,
                    :usuario,
                    :modulo,
                    :accion,
                    :detalle,
                    :direccion_ip,
                    :navegador,
                    NOW()
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":id_usuario" =>
                $idUsuario !== null
                && $idUsuario > 0
                    ? $idUsuario
                    : null,

            ":usuario" =>
                $usuario !== ""
                    ? mb_substr(
                        $usuario,
                        0,
                        50,
                        "UTF-8"
                    )
                    : "SISTEMA",

            ":modulo" =>
                normalizarTextoAuditoria(
                    $modulo,
                    100
                ),

            ":accion" =>
                normalizarTextoAuditoria(
                    $accion,
                    100
                ),

            ":detalle" =>
                $detalleCompleto,

            ":direccion_ip" =>
                obtenerIpAuditoria(),

            ":navegador" =>
                mb_substr(
                    (string) (
                        $_SERVER["HTTP_USER_AGENT"]
                        ?? ""
                    ),
                    0,
                    255,
                    "UTF-8"
                )
        ]);

    } catch (Throwable $error) {

        error_log(
            "Error al registrar auditoría: "
            . $error->getMessage()
        );
    }
}

function obtenerIpAuditoria(): string
{
    $candidatos = [
        $_SERVER["HTTP_CF_CONNECTING_IP"]
            ?? null,

        $_SERVER["HTTP_X_FORWARDED_FOR"]
            ?? null,

        $_SERVER["REMOTE_ADDR"]
            ?? null
    ];

    foreach ($candidatos as $candidato) {

        if (!is_string($candidato)) {
            continue;
        }

        $ip = trim(
            explode(",", $candidato)[0]
        );

        if (
            filter_var(
                $ip,
                FILTER_VALIDATE_IP
            )
        ) {
            return mb_substr(
                $ip,
                0,
                45,
                "UTF-8"
            );
        }
    }

    return "0.0.0.0";
}

function convertirJsonAuditoria(
    array $datos
): string {

    $datos =
        ocultarDatosSensiblesAuditoria(
            $datos
        );

    $json = json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE
    );

    return $json !== false
        ? $json
        : "{}";
}

function ocultarDatosSensiblesAuditoria(
    array $datos
): array {

    $sensibles = [
        "password",
        "contrasena",
        "contraseña",
        "token",
        "csrf_token",
        "clave",
        "secret"
    ];

    foreach ($datos as $clave => $valor) {

        $claveNormalizada =
            mb_strtolower(
                (string) $clave,
                "UTF-8"
            );

        if (
            in_array(
                $claveNormalizada,
                $sensibles,
                true
            )
        ) {
            $datos[$clave] =
                "[PROTEGIDO]";

            continue;
        }

        if (is_array($valor)) {

            $datos[$clave] =
                ocultarDatosSensiblesAuditoria(
                    $valor
                );
        }
    }

    return $datos;
}

function normalizarTextoAuditoria(
    string $valor,
    int $longitud
): string {

    $valor = preg_replace(
        '/\s+/u',
        ' ',
        trim($valor)
    ) ?? "";

    return mb_substr(
        $valor,
        0,
        $longitud,
        "UTF-8"
    );
}