<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: prueba_conexion.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


$host = "localhost";
$usuario = "root";
$password = "";
$bd = "bd_admision_iestp";

try{

    $conexion = new PDO(
        "mysql:host=$host;dbname=$bd",
        $usuario,
        $password
    );

    echo "CONEXION EXITOSA";

}catch(PDOException $e){

    echo "ERROR: " . $e->getMessage();
}

?>