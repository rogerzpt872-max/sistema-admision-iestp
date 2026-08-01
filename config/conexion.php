<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/conexion.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


class Conexion
{
    /*
    |--------------------------------------------------------------------------
    | Configuración de MySQL
    |--------------------------------------------------------------------------
    */

    private static string $host = "localhost";
    private static string $puerto = "3306";
    private static string $baseDatos = "bd_admision_iestp";
    private static string $usuario = "root";
    private static string $password = "";
    private static string $charset = "utf8mb4";

    /*
    |--------------------------------------------------------------------------
    | Instancia única de conexión
    |--------------------------------------------------------------------------
    */

    private static ?PDO $conexion = null;

    /*
    |--------------------------------------------------------------------------
    | Obtener conexión
    |--------------------------------------------------------------------------
    */

    public static function obtener(): PDO
    {
        if (self::$conexion === null) {

            try {

                $dsn =
                    "mysql:host=" . self::$host .
                    ";port=" . self::$puerto .
                    ";dbname=" . self::$baseDatos .
                    ";charset=" . self::$charset;

                self::$conexion = new PDO(
                    $dsn,
                    self::$usuario,
                    self::$password,
                    [
                        PDO::ATTR_ERRMODE =>
                            PDO::ERRMODE_EXCEPTION,

                        PDO::ATTR_DEFAULT_FETCH_MODE =>
                            PDO::FETCH_ASSOC,

                        PDO::ATTR_EMULATE_PREPARES =>
                            false,

                        PDO::ATTR_STRINGIFY_FETCHES =>
                            false
                    ]
                );

            } catch (PDOException $error) {

                /*
                |--------------------------------------------------------------------------
                | Registrar detalle técnico
                |--------------------------------------------------------------------------
                */

                error_log(
                    "Error de conexión MySQL: "
                    .
                    $error->getMessage()
                );

                /*
                |--------------------------------------------------------------------------
                | Mensaje para el usuario
                |--------------------------------------------------------------------------
                */

                http_response_code(500);

                die(
                    "<!DOCTYPE html>
                    <html lang='es'>
                    <head>
                        <meta charset='UTF-8'>
                        <meta name='viewport'
                              content='width=device-width, initial-scale=1'>

                        <title>Error de conexión</title>

                        <style>
                            body {
                                margin: 0;
                                min-height: 100vh;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                background: #f1f3f5;
                                font-family: Arial, sans-serif;
                            }

                            .error-conexion {
                                width: 90%;
                                max-width: 520px;
                                padding: 30px;
                                background: white;
                                border-radius: 15px;
                                box-shadow:
                                    0 10px 30px
                                    rgba(0, 0, 0, .15);
                                text-align: center;
                            }

                            .error-conexion h2 {
                                margin-top: 0;
                                color: #dc3545;
                            }

                            .error-conexion p {
                                color: #495057;
                                line-height: 1.6;
                            }

                            .error-conexion code {
                                display: block;
                                margin-top: 15px;
                                padding: 12px;
                                background: #f8f9fa;
                                border-radius: 8px;
                                color: #212529;
                            }
                        </style>
                    </head>

                    <body>

                        <div class='error-conexion'>

                            <h2>
                                No fue posible conectarse
                            </h2>

                            <p>
                                Verifica que MySQL esté iniciado en XAMPP
                                y que la base de datos exista.
                            </p>

                            <code>
                                Base de datos:
                                bd_admision_iestp
                            </code>

                        </div>

                    </body>
                    </html>"
                );

            }

        }

        return self::$conexion;
    }

    /*
    |--------------------------------------------------------------------------
    | Evitar crear objetos de esta clase
    |--------------------------------------------------------------------------
    */

    private function __construct()
    {
    }

    private function __clone()
    {
    }
}