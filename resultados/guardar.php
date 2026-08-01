<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/guardar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
administradorDocente();

if ($_SERVER["REQUEST_METHOD"] != "POST") {

    header("Location: registrar.php");
    exit();

}

$pdo = Conexion::obtener();

if (
    empty($_SESSION["csrf_registrar_resultado"]) ||
    empty($_POST["csrf_token"]) ||
    !hash_equals(
        $_SESSION["csrf_registrar_resultado"],
        (string)$_POST["csrf_token"]
    )
) {
    $_SESSION["error"]="La sesión del formulario expiró.";
    header("Location: registrar.php");
    exit();
}


$id_postulante = intval($_POST["id_postulante"]);
$puntaje = floatval($_POST["puntaje"]);
$fecha = $_POST["fecha_examen"];
$resultado = trim($_POST["resultado"]);
$observaciones = preg_replace('/\s+/',' ',trim($_POST["observaciones"]));
$fecha = trim($fecha);
$correoDummy = null;

/*
=========================================
VALIDACIONES
=========================================
*/

if ($id_postulante <= 0) {

    $_SESSION["error"] = "Seleccione un postulante.";

    header("Location: registrar.php");
    exit();

}

if ($puntaje < 0 || $puntaje > 100) {

    $_SESSION["error"] = "El puntaje debe estar entre 0 y 100.";

    header("Location: registrar.php");
    exit();

}

/*
=========================================
VALIDAR SI YA EXISTE EXAMEN
=========================================
*/

$sql = "SELECT COUNT(*) FROM examenes WHERE id_postulante=?";

$stmt = $pdo->prepare($sql);

$stmt->execute([$id_postulante]);

if ($stmt->fetchColumn() > 0) {

    $_SESSION["error"] =
    "El postulante ya tiene un examen registrado.";

    header("Location: registrar.php");

    exit();

}

/*
=========================================
CALCULAR RESULTADO AUTOMÁTICO
=========================================
*/

$puntaje_minimo = defined("PUNTAJE_MINIMO") ? (float)PUNTAJE_MINIMO : 55;

if ($puntaje >= $puntaje_minimo) {

    $resultado = "APROBADO";

    $estado_postulante = "EVALUADO";

} else {

    $resultado = "DESAPROBADO";

    $estado_postulante = "NO ADMITIDO";

}

try{

$pdo->beginTransaction();

/*
=========================================
GUARDAR EXAMEN
=========================================
*/

$sql="

INSERT INTO examenes
(

id_postulante,

puntaje,

resultado,

fecha_examen,

observaciones

)

VALUES

(

?,

?,

?,

?,

?

)

";

$stmt=$pdo->prepare($sql);

$stmt->execute([

$id_postulante,

$puntaje,

$resultado,

$fecha,

$observaciones

]);

/*
=========================================
ACTUALIZAR POSTULANTE
=========================================
*/

$sql="

UPDATE postulantes

SET

estado_postulacion=?

WHERE id_postulante=?

";

$stmt=$pdo->prepare($sql);

$stmt->execute([

$estado_postulante,

$id_postulante

]);

$pdo->commit();
$_SESSION["csrf_registrar_resultado"]=bin2hex(random_bytes(32));

$_SESSION["mensaje"]=
"Resultado registrado correctamente.";

}
catch(Exception $e){

$pdo->rollBack();

$_SESSION["error"]=
"Error al registrar el resultado.";

}

header("Location:listar.php");

exit();

?>