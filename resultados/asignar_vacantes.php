<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/asignar_vacantes.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
soloAdministrador();

$pdo = Conexion::obtener();

/*
|--------------------------------------------------------------------------
| Obtener puntaje mínimo
|--------------------------------------------------------------------------
*/

$configuracion = $pdo->query("
    SELECT puntaje_aprobatorio
    FROM configuracion
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$puntajeMinimo = isset($configuracion["puntaje_aprobatorio"])
    ? (float)$configuracion["puntaje_aprobatorio"]
    : 55;

try{

    $pdo->beginTransaction();

    /*
    ======================================================
    RECORRER TODAS LAS CARRERAS
    ======================================================
    */

    $carreras = $pdo->query("
        SELECT
            id_carrera,
            vacantes
        FROM carreras
        WHERE estado=1
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach($carreras as $carrera){

        $idCarrera = $carrera["id_carrera"];
        $vacantes = (int)$carrera["vacantes"];

        /*
        =============================================
        OBTENER POSTULANTES ORDENADOS POR PUNTAJE
        =============================================
        */

        $sql="

        SELECT

        p.id_postulante,

        e.puntaje

        FROM postulantes p

        INNER JOIN examenes e

        ON p.id_postulante=e.id_postulante

        WHERE p.id_carrera=?

        ORDER BY

        e.puntaje DESC,

        p.apellido_paterno,

        p.apellido_materno,

        p.nombres

        ";

        $stmt=$pdo->prepare($sql);

        $stmt->execute([$idCarrera]);

        $lista=$stmt->fetchAll(PDO::FETCH_ASSOC);

        $puesto=1;

        foreach($lista as $fila){

            $estado="NO ADMITIDO";

            if(
                $puesto <= $vacantes &&
                $fila["puntaje"] >= $puntajeMinimo
            ){

                $estado="ADMITIDO";

            }

            /*
            ===============================
            ACTUALIZAR ESTADO
            ===============================
            */

            $update=$pdo->prepare("

            UPDATE postulantes

            SET estado_postulacion=?

            WHERE id_postulante=?

            ");

            $update->execute([

                $estado,

                $fila["id_postulante"]

            ]);

            $puesto++;

        }

    }

    $pdo->commit();

    $_SESSION["mensaje"]=
    "Las vacantes fueron asignadas correctamente.";

}catch(Exception $e){

    $pdo->rollBack();

    $_SESSION["error"]=
    "Ocurrió un error durante la asignación.";

}

header("Location: ranking.php");

exit();

?>