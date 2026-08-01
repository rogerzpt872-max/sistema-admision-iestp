<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/actualizar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
administradorDocente();

if ($_SERVER["REQUEST_METHOD"] != "POST") {

    header("Location:listar.php");
    exit();

}

$pdo = Conexion::obtener();

$idExamen = intval($_POST["id_examen"]);
$idPostulante = intval($_POST["id_postulante"]);

$puntaje = floatval($_POST["puntaje"]);
$fecha = $_POST["fecha_examen"];
$observaciones = trim($_POST["observaciones"]);

if ($puntaje < 0 || $puntaje > 100) {

    $_SESSION["error"]="El puntaje debe estar entre 0 y 100.";

    header("Location:editar.php?id=".$idExamen);

    exit();

}

/*
==========================================
PUNTAJE MÍNIMO
==========================================
*/

$puntajeMinimo = 55;

/*
==========================================
CALCULAR RESULTADO
==========================================
*/

if($puntaje >= $puntajeMinimo){

    $resultado="APROBADO";
    $estado="EVALUADO";

}else{

    $resultado="DESAPROBADO";
    $estado="NO ADMITIDO";

}

try{

$pdo->beginTransaction();

/*
==========================================
ACTUALIZAR EXAMEN
==========================================
*/

$sql="

UPDATE examenes

SET

puntaje=?,

resultado=?,

fecha_examen=?,

observaciones=?

WHERE id_examen=?

";

$stmt=$pdo->prepare($sql);

$stmt->execute([

$puntaje,

$resultado,

$fecha,

$observaciones,

$idExamen

]);

/*
==========================================
ACTUALIZAR POSTULANTE
==========================================
*/

$sql="

UPDATE postulantes

SET

estado_postulacion=?

WHERE id_postulante=?

";

$stmt=$pdo->prepare($sql);

$stmt->execute([

$estado,

$idPostulante

]);

$pdo->commit();

$_SESSION["mensaje"]="Resultado actualizado correctamente.";

}catch(Exception $e){

$pdo->rollBack();

$_SESSION["error"]="Error al actualizar el resultado.";

}

header("Location:listar.php");

exit();

?>