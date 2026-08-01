<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: eliminar_postulante.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once("config/auth.php");
require_once("config/permisos.php");

exigirAdministrador();

?>
<?php

require_once("config/auth.php");

session_start();

if(!isset($_SESSION["usuario"])){
    header("Location:login.php");
    exit();
}

if($_SESSION["rol"]!="Administrador"){
    die("Acceso denegado");
}

require_once("config/conexion.php");

$pdo = Conexion::obtener();

if(!isset($_GET["id"])){
    header("Location:listar_postulantes.php");
    exit();
}

$id = $_GET["id"];

/*==============================
OBTENER FOTO
==============================*/

$stmt = $pdo->prepare("SELECT foto FROM postulantes WHERE id_postulante=?");
$stmt->execute([$id]);

$postulante = $stmt->fetch(PDO::FETCH_ASSOC);

if($postulante){

    if(!empty($postulante["foto"])){

        $ruta = "fotos/".$postulante["foto"];

        if(file_exists($ruta)){
            unlink($ruta);
        }

    }

}

/*==============================
ELIMINAR
==============================*/

$stmt = $pdo->prepare("DELETE FROM postulantes WHERE id_postulante=?");
$stmt->execute([$id]);

header("Location:listar_postulantes.php");
exit();

?>