<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_carreras/funciones.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


function obtenerReporteCarrera(
    PDO $pdo,
    int $idCarrera
): array {

    $stmt = $pdo->prepare(
        "SELECT
            id_carrera,
            codigo,
            nombre,
            vacantes
         FROM carreras
         WHERE id_carrera = ?
           AND estado = 1
         LIMIT 1"
    );

    $stmt->execute([
        $idCarrera
    ]);

    $carrera = $stmt->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$carrera) {
        throw new Exception(
            "La carrera seleccionada no existe."
        );
    }

    $stmt = $pdo->prepare(
        "SELECT
            p.id_postulante,
            p.codigo_postulante,
            p.dni,
            p.apellido_paterno,
            p.apellido_materno,
            p.nombres,
            p.estado_postulacion,
            e.id_examen,
            e.puntaje,
            e.resultado,
            e.fecha_examen
         FROM postulantes p
         INNER JOIN examenes e
            ON e.id_postulante = p.id_postulante
         WHERE p.id_carrera = ?
         ORDER BY
            e.puntaje DESC,
            p.apellido_paterno ASC,
            p.apellido_materno ASC,
            p.nombres ASC"
    );

    $stmt->execute([
        $idCarrera
    ]);

    $filas = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

    $puesto = 0;
    $puestoVisible = 0;
    $puntajeAnterior = null;

    foreach ($filas as $indice => &$fila) {

        $puesto++;

        $puntajeActual =
            (float) $fila["puntaje"];

        if (
            $puntajeAnterior === null
            ||
            $puntajeActual !== $puntajeAnterior
        ) {
            $puestoVisible = $puesto;
        }

        $fila["puesto"] =
            $puestoVisible;

        $puntajeAnterior =
            $puntajeActual;
    }

    unset($fila);

    return [
        "carrera" => $carrera,
        "filas" => $filas
    ];
}
