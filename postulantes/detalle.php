<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/detalle.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

/*
|--------------------------------------------------------------------------
| Permisos
|--------------------------------------------------------------------------
*/

administradorDocente();

$pdo = Conexion::obtener();

/*
|--------------------------------------------------------------------------
| Validar ID
|--------------------------------------------------------------------------
*/

$idPostulante = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idPostulante || $idPostulante <= 0) {

    $_SESSION["error"] =
        "El postulante solicitado no es válido.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Consultar postulante y último examen
|--------------------------------------------------------------------------
*/

try {

    $sql = "SELECT
                p.id_postulante,
                p.codigo_postulante,
                p.dni,
                p.apellido_paterno,
                p.apellido_materno,
                p.nombres,
                p.fecha_nacimiento,
                p.sexo,
                p.correo,
                p.celular,
                p.direccion,
                p.foto,
                p.estado_postulacion,
                p.estado,
                p.fecha_registro,
                p.fecha_actualizacion,
                c.codigo AS codigo_carrera,
                c.nombre AS carrera,
                e.puntaje,
                e.resultado,
                e.fecha_examen,
                e.observaciones
            FROM postulantes p
            INNER JOIN carreras c
                ON p.id_carrera = c.id_carrera
            LEFT JOIN examenes e
                ON e.id_examen = (
                    SELECT e2.id_examen
                    FROM examenes e2
                    WHERE e2.id_postulante = p.id_postulante
                    ORDER BY
                        e2.fecha_examen DESC,
                        e2.id_examen DESC
                    LIMIT 1
                )
            WHERE p.id_postulante = ?
            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $idPostulante
    ]);

    $postulante = $stmt->fetch(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $error) {

    error_log(
        "Error al consultar detalle del postulante: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] =
        "No fue posible cargar el detalle del postulante.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}

if (!$postulante) {

    $_SESSION["error"] =
        "El postulante no existe.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Datos formateados
|--------------------------------------------------------------------------
*/

$nombreCompleto = trim(
    $postulante["apellido_paterno"]
    .
    " "
    .
    $postulante["apellido_materno"]
    .
    ", "
    .
    $postulante["nombres"]
);

$rutaFoto =
    URL_BASE
    .
    "assets/img/sin_foto.png";

if (!empty($postulante["foto"])) {

    $nombreFoto = basename(
        (string) $postulante["foto"]
    );

    $archivoFoto =
        __DIR__
        .
        "/../fotos/"
        .
        $nombreFoto;

    if (is_file($archivoFoto)) {

        $rutaFoto =
            URL_BASE
            .
            "fotos/"
            .
            rawurlencode($nombreFoto);
    }
}

$sexoTexto = match (
    $postulante["sexo"]
    ?? ""
) {
    "M" => "Masculino",
    "F" => "Femenino",
    default => "No especificado"
};

$estadoPostulacion = strtoupper(
    trim(
        (string) (
            $postulante["estado_postulacion"]
            ?? "REGISTRADO"
        )
    )
);

if ($estadoPostulacion === "ADMITIDO") {

    $claseEstado = "bg-success";

} elseif ($estadoPostulacion === "NO ADMITIDO") {

    $claseEstado = "bg-danger";

} elseif ($estadoPostulacion === "EVALUADO") {

    $claseEstado =
        "bg-warning text-dark";

} else {

    $estadoPostulacion =
        "REGISTRADO";

    $claseEstado =
        "bg-primary";
}

$fechaNacimiento = !empty(
    $postulante["fecha_nacimiento"]
)
    ? date(
        "d/m/Y",
        strtotime(
            $postulante["fecha_nacimiento"]
        )
    )
    : "Sin registrar";

$fechaRegistro = !empty(
    $postulante["fecha_registro"]
)
    ? date(
        "d/m/Y H:i",
        strtotime(
            $postulante["fecha_registro"]
        )
    )
    : "Sin registrar";

$fechaActualizacion = !empty(
    $postulante["fecha_actualizacion"]
)
    ? date(
        "d/m/Y H:i",
        strtotime(
            $postulante["fecha_actualizacion"]
        )
    )
    : "Sin actualizaciones";

$fechaExamen = !empty(
    $postulante["fecha_examen"]
)
    ? date(
        "d/m/Y",
        strtotime(
            $postulante["fecha_examen"]
        )
    )
    : "Sin registrar";

require __DIR__ . "/../includes/header.php";

?>

<div
    class="d-flex justify-content-between align-items-center
           flex-wrap gap-2 mb-4"
>

    <div>

        <h2 class="titulo-modulo mb-1">

            <i class="fa-solid fa-address-card"></i>

            Detalle del Postulante

        </h2>

        <p class="text-muted mb-0">

            <?= htmlspecialchars(
                $postulante["codigo_postulante"]
                ?: "SIN CÓDIGO"
            ) ?>

        </p>

    </div>

    <div class="d-flex gap-2 flex-wrap">

        <a
            href="<?= URL_BASE ?>postulantes/listar.php"
            class="btn btn-secondary"
        >

            <i class="fa-solid fa-arrow-left"></i>

            Volver

        </a>

        <?php if (esUsuarioInterno()): ?>

            <a
                href="<?= URL_BASE ?>postulantes/editar.php?id=<?= (int) $postulante["id_postulante"] ?>"
                class="btn btn-warning"
            >

                <i class="fa-solid fa-pen"></i>

                Editar

            </a>

        <?php endif; ?>

        <a
            href="<?= URL_BASE ?>carnets/carnet.php?id=<?= (int) $postulante["id_postulante"] ?>"
            class="btn btn-success"
            target="_blank"
        >

            <i class="fa-solid fa-id-card"></i>

            Carnet

        </a>

        <a
            href="<?= URL_BASE ?>postulantes/constancia.php?id=<?= (int) $postulante["id_postulante"] ?>"
            class="btn btn-info text-white"
            target="_blank"
        >

            <i class="fa-solid fa-file-lines"></i>

            Constancia

        </a>

    </div>

</div>

<?php if ((int) $postulante["estado"] === 0): ?>

    <div class="alert alert-warning">

        <i class="fa-solid fa-triangle-exclamation"></i>

        Este postulante se encuentra desactivado.

    </div>

<?php endif; ?>

<div class="row g-4">

    <div class="col-lg-4">

        <div class="card h-100 shadow-sm">

            <div class="card-body text-center">

                <img
                    src="<?= htmlspecialchars($rutaFoto) ?>"
                    alt="Fotografía del postulante"
                    class="img-thumbnail mb-3"
                    style="
                        width: 220px;
                        height: 270px;
                        object-fit: cover;
                    "
                    onerror="this.src='<?= URL_BASE ?>assets/img/sin_foto.png'"
                >

                <h4>

                    <?= htmlspecialchars($nombreCompleto) ?>

                </h4>

                <p class="text-primary fw-bold">

                    <?= htmlspecialchars(
                        $postulante["codigo_postulante"]
                        ?: "SIN CÓDIGO"
                    ) ?>

                </p>

                <span
                    class="badge <?= $claseEstado ?> fs-6"
                >

                    <?= htmlspecialchars($estadoPostulacion) ?>

                </span>

            </div>

        </div>

    </div>

    <div class="col-lg-8">

        <div class="card mb-4 shadow-sm">

            <div class="card-header bg-primary text-white">

                <h5 class="mb-0">

                    <i class="fa-solid fa-user"></i>

                    Información personal

                </h5>

            </div>

            <div class="card-body">

                <div class="row">

                    <div class="col-md-6 mb-3">

                        <strong>DNI</strong>

                        <div>

                            <?= htmlspecialchars(
                                $postulante["dni"]
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <strong>Sexo</strong>

                        <div>

                            <?= htmlspecialchars($sexoTexto) ?>

                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <strong>Fecha de nacimiento</strong>

                        <div>

                            <?= htmlspecialchars(
                                $fechaNacimiento
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <strong>Fecha de inscripción</strong>

                        <div>

                            <?= htmlspecialchars(
                                $fechaRegistro
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <strong>Última actualización</strong>

                        <div>

                            <?= htmlspecialchars(
                                $fechaActualizacion
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <strong>Correo electrónico</strong>

                        <div>

                            <?php if (!empty($postulante["correo"])): ?>

                                <a
                                    href="mailto:<?= htmlspecialchars(
                                        $postulante["correo"]
                                    ) ?>"
                                >

                                    <?= htmlspecialchars(
                                        $postulante["correo"]
                                    ) ?>

                                </a>

                            <?php else: ?>

                                Sin registrar

                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <strong>Celular</strong>

                        <div>

                            <?= htmlspecialchars(
                                $postulante["celular"]
                                ?: "Sin registrar"
                            ) ?>

                        </div>

                    </div>

                    <div class="col-12">

                        <strong>Dirección</strong>

                        <div>

                            <?= htmlspecialchars(
                                $postulante["direccion"]
                                ?: "Sin registrar"
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="card mb-4 shadow-sm">

            <div class="card-header bg-success text-white">

                <h5 class="mb-0">

                    <i class="fa-solid fa-graduation-cap"></i>

                    Información académica

                </h5>

            </div>

            <div class="card-body">

                <div class="row">

                    <div class="col-md-4 mb-3">

                        <strong>Código de carrera</strong>

                        <div>

                            <?= htmlspecialchars(
                                $postulante["codigo_carrera"]
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-8 mb-3">

                        <strong>Carrera</strong>

                        <div>

                            <?= htmlspecialchars(
                                $postulante["carrera"]
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="card shadow-sm">

            <div class="card-header bg-warning">

                <h5 class="mb-0">

                    <i class="fa-solid fa-file-signature"></i>

                    Resultado del examen

                </h5>

            </div>

            <div class="card-body">

                <?php if ($postulante["puntaje"] === null): ?>

                    <div class="alert alert-info mb-0">

                        <i class="fa-solid fa-circle-info"></i>

                        Este postulante todavía no tiene un resultado
                        de examen registrado.

                    </div>

                <?php else: ?>

                    <?php

                    $resultadoExamen = strtoupper(
                        trim(
                            (string) (
                                $postulante["resultado"]
                                ?? "PENDIENTE"
                            )
                        )
                    );

                    if (
                        $resultadoExamen
                        ===
                        "APROBADO"
                    ) {

                        $claseResultado =
                            "bg-success";

                    } elseif (
                        $resultadoExamen
                        ===
                        "DESAPROBADO"
                    ) {

                        $claseResultado =
                            "bg-danger";

                    } else {

                        $resultadoExamen =
                            "PENDIENTE";

                        $claseResultado =
                            "bg-warning text-dark";
                    }

                    ?>

                    <div class="row">

                        <div class="col-md-4 mb-3">

                            <strong>Puntaje</strong>

                            <div class="fs-4 fw-bold">

                                <?= number_format(
                                    (float) $postulante["puntaje"],
                                    2
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-4 mb-3">

                            <strong>Resultado</strong>

                            <div>

                                <span
                                    class="badge <?= $claseResultado ?> fs-6"
                                >

                                    <?= htmlspecialchars(
                                        $resultadoExamen
                                    ) ?>

                                </span>

                            </div>

                        </div>

                        <div class="col-md-4 mb-3">

                            <strong>Fecha de examen</strong>

                            <div>

                                <?= htmlspecialchars(
                                    $fechaExamen
                                ) ?>

                            </div>

                        </div>

                        <div class="col-12">

                            <strong>Observaciones</strong>

                            <div>

                                <?= nl2br(
                                    htmlspecialchars(
                                        $postulante["observaciones"]
                                        ?: "Sin observaciones"
                                    )
                                ) ?>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . "/../includes/footer.php"; ?>