<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: configuracion/guardar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header(
        "Location: "
        .
        URL_BASE
        .
        "configuracion/index.php"
    );

    exit();
}

if (
    empty($_POST["csrf_token"])
    ||
    empty($_SESSION["csrf_configuracion"])
    ||
    !hash_equals(
        $_SESSION["csrf_configuracion"],
        $_POST["csrf_token"]
    )
) {

    $_SESSION["error"] =
        "La sesión del formulario venció. Intente nuevamente.";

    header(
        "Location: "
        .
        URL_BASE
        .
        "configuracion/index.php"
    );

    exit();
}

$pdo = Conexion::obtener();

$camposTexto = [
    "nombre_institucion",
    "nombre_sistema",
    "lema_institucional",
    "direccion",
    "telefono",
    "correo",
    "pagina_web",
    "nombre_director",
    "presidente_admision",
    "secretario_academico",
    "periodo_admision",
    "fecha_examen",
    "hora_examen",
    "estado_proceso",
    "texto_reverso_carnet",
    "pie_reportes",
    "texto_legal",
    "color_principal",
    "color_secundario",
    "color_menu",
    "moneda",
    "serie_recibo",
    "responsable_caja",
    "texto_comprobante",
    "criterio_desempate",
    "orientacion_reportes",
    "correo_notificaciones",
    "mensaje_mantenimiento",
    "prefijo_postulante",
    "texto_bienvenida",
    "subtexto_bienvenida",
    "frase_login",
    "autor_frase_login",
    "correo_admision",
    "facebook_url",
    "instagram_url",
    "youtube_url",
    "tiktok_url",
    "whatsapp_url",
    "google_maps_url",
    "prospecto_url",
    "cronograma_url",
    "resultados_url",
    "mesa_partes_url"
];

$datos = [];

foreach ($camposTexto as $campo) {

    $datos[$campo] = trim(
        (string) (
            $_POST[$campo]
            ??
            ""
        )
    );
}

$puntajeAprobatorio = filter_input(
    INPUT_POST,
    "puntaje_aprobatorio",
    FILTER_VALIDATE_FLOAT
);

$vacantesDefecto = filter_input(
    INPUT_POST,
    "vacantes_defecto",
    FILTER_VALIDATE_INT
);


$montoAdmision = filter_input(
    INPUT_POST,
    "monto_admision",
    FILTER_VALIDATE_FLOAT
);

$puntajeMaximo = filter_input(
    INPUT_POST,
    "puntaje_maximo",
    FILTER_VALIDATE_FLOAT
);

$registrosPdf = filter_input(
    INPUT_POST,
    "registros_pdf",
    FILTER_VALIDATE_INT
);

$duracionSesion = filter_input(
    INPUT_POST,
    "duracion_sesion",
    FILTER_VALIDATE_INT
);

$intentosLogin = filter_input(
    INPUT_POST,
    "intentos_login",
    FILTER_VALIDATE_INT
);

$minutosBloqueo = filter_input(
    INPUT_POST,
    "minutos_bloqueo",
    FILTER_VALIDATE_INT
);

$diasCambioClave = filter_input(
    INPUT_POST,
    "dias_cambio_clave",
    FILTER_VALIDATE_INT
);

$correlativoInicial = filter_input(
    INPUT_POST,
    "correlativo_inicial",
    FILTER_VALIDATE_INT
);

$opacidadFondoLogin = filter_input(
    INPUT_POST,
    "opacidad_fondo_login",
    FILTER_VALIDATE_FLOAT
);

$intervaloCarrusel = filter_input(
    INPUT_POST,
    "intervalo_carrusel",
    FILTER_VALIDATE_INT
);



$camposBooleanos = [
    "permitir_pago_duplicado",
    "mostrar_firma_recibo",
    "publicar_resultados",
    "mostrar_ranking_general",
    "ranking_por_carrera",
    "estado_automatico_examen",
    "auditoria_activa",
    "mostrar_ultimo_acceso",
    "alerta_sin_pago",
    "alerta_sin_examen",
    "alerta_vacantes_completas",
    "alerta_proceso_cierre",
    "modo_mantenimiento",
    "registro_postulantes_activo",
    "impresion_carnet_activa",
    "consulta_publica_activa",
    "mostrar_enlaces_login",
    "mostrar_carrusel_login"
];

try {

    if (
        $datos["nombre_institucion"] === ""
        ||
        $datos["nombre_sistema"] === ""
    ) {
        throw new Exception(
            "Complete los campos obligatorios."
        );
    }


    $limitesTexto = [
        "nombre_institucion" => 180,
        "nombre_sistema" => 150,
        "lema_institucional" => 220,
        "direccion" => 255,
        "telefono" => 30,
        "correo" => 150,
        "pagina_web" => 255,
        "nombre_director" => 180,
        "presidente_admision" => 180,
        "secretario_academico" => 180,
        "periodo_admision" => 60,
        "estado_proceso" => 20,
        "texto_reverso_carnet" => 1000,
        "pie_reportes" => 500,
        "texto_legal" => 1000,
        "moneda" => 10,
        "serie_recibo" => 30,
        "responsable_caja" => 180,
        "texto_comprobante" => 500,
        "criterio_desempate" => 255,
        "orientacion_reportes" => 20,
        "correo_notificaciones" => 150,
        "mensaje_mantenimiento" => 1000,
        "prefijo_postulante" => 20,
        "texto_bienvenida" => 220,
        "subtexto_bienvenida" => 500,
        "frase_login" => 500,
        "autor_frase_login" => 150,
        "correo_admision" => 150
    ];

    foreach ($limitesTexto as $campoTexto => $limite) {
        if (mb_strlen($datos[$campoTexto] ?? "", "UTF-8") > $limite) {
            throw new Exception(
                "El campo " . str_replace("_", " ", $campoTexto) .
                " supera el máximo de " . $limite . " caracteres."
            );
        }
    }

    if (
        $datos["correo"] !== ""
        &&
        !filter_var(
            $datos["correo"],
            FILTER_VALIDATE_EMAIL
        )
    ) {
        throw new Exception(
            "El correo institucional no es válido."
        );
    }

    if (
        $puntajeAprobatorio === false
        ||
        $puntajeAprobatorio < 0 || $puntajeAprobatorio > $puntajeMaximo
    ) {
        throw new Exception(
            "El puntaje aprobatorio no es válido."
        );
    }

    if (
        $vacantesDefecto === false
        ||
        $vacantesDefecto < 1
    ) {
        throw new Exception(
            "Las vacantes por defecto no son válidas."
        );
    }

    if (
        !in_array(
            $datos["estado_proceso"],
            [
                "ABIERTO",
                "CERRADO",
                "FINALIZADO"
            ],
            true
        )
    ) {
        throw new Exception(
            "El estado del proceso no es válido."
        );
    }

    foreach (
        [
            "color_principal",
            "color_secundario",
            "color_menu"
        ]
        as $campoColor
    ) {

        if (
            !preg_match(
                '/^#[0-9A-Fa-f]{6}$/',
                $datos[$campoColor]
            )
        ) {
            throw new Exception(
                "Uno de los colores seleccionados no es válido."
            );
        }
    }

    if (
        $montoAdmision === false
        ||
        $montoAdmision < 0
    ) {
        throw new Exception(
            "El monto de admisión no es válido."
        );
    }

    if (
        $puntajeMaximo === false
        ||
        $puntajeMaximo <= 0
    ) {
        throw new Exception(
            "El puntaje máximo no es válido."
        );
    }

    if (
        $registrosPdf === false
        ||
        $registrosPdf < 10
        ||
        $registrosPdf > 60
    ) {
        throw new Exception(
            "Los registros por PDF deben estar entre 10 y 60."
        );
    }

    foreach (
        [
            "duracion_sesion" => $duracionSesion,
            "intentos_login" => $intentosLogin,
            "minutos_bloqueo" => $minutosBloqueo,
            "dias_cambio_clave" => $diasCambioClave,
            "correlativo_inicial" => $correlativoInicial
        ]
        as $campoNumero => $valorNumero
    ) {
        if (
            $valorNumero === false
            ||
            $valorNumero < 0
        ) {
            throw new Exception(
                "El campo "
                .
                $campoNumero
                .
                " no es válido."
            );
        }
    }


    if ($duracionSesion < 5 || $duracionSesion > 1440) {
        throw new Exception("La duración de sesión debe estar entre 5 y 1440 minutos.");
    }

    if ($intentosLogin < 1 || $intentosLogin > 20) {
        throw new Exception("Los intentos de inicio de sesión deben estar entre 1 y 20.");
    }

    if ($minutosBloqueo < 1 || $minutosBloqueo > 1440) {
        throw new Exception("El tiempo de bloqueo debe estar entre 1 y 1440 minutos.");
    }

    if ($diasCambioClave < 1 || $diasCambioClave > 3650) {
        throw new Exception("Los días para cambio de contraseña no pueden superar 3650.");
    }

    if ($correlativoInicial < 1) {
        throw new Exception("El correlativo inicial debe ser mayor que cero.");
    }

    if (
        $datos["correo_notificaciones"] !== ""
        &&
        !filter_var(
            $datos["correo_notificaciones"],
            FILTER_VALIDATE_EMAIL
        )
    ) {
        throw new Exception(
            "El correo de notificaciones no es válido."
        );
    }


    if (
        $datos["correo_admision"] !== ""
        &&
        !filter_var(
            $datos["correo_admision"],
            FILTER_VALIDATE_EMAIL
        )
    ) {
        throw new Exception(
            "El correo de admisión no es válido."
        );
    }

    $camposUrl = [
        "pagina_web",
        "facebook_url",
        "instagram_url",
        "youtube_url",
        "tiktok_url",
        "whatsapp_url",
        "google_maps_url",
        "prospecto_url",
        "cronograma_url",
        "resultados_url",
        "mesa_partes_url"
    ];

    foreach ($camposUrl as $campoUrl) {

        if (
            $datos[$campoUrl] !== ""
            &&
            !filter_var(
                $datos[$campoUrl],
                FILTER_VALIDATE_URL
            )
        ) {
            throw new Exception(
                "El enlace "
                .
                $campoUrl
                .
                " no es válido. Debe comenzar con http:// o https://."
            );
        }
    }

    $datos["monto_admision"] =
        $montoAdmision;

    $datos["puntaje_maximo"] =
        $puntajeMaximo;

    $datos["registros_pdf"] =
        $registrosPdf;

    $datos["duracion_sesion"] =
        $duracionSesion;

    $datos["intentos_login"] =
        $intentosLogin;

    $datos["minutos_bloqueo"] =
        $minutosBloqueo;

    $datos["dias_cambio_clave"] =
        $diasCambioClave;

    $datos["correlativo_inicial"] =
        $correlativoInicial;

    if (
        $opacidadFondoLogin === false
        ||
        $opacidadFondoLogin < 0.20
        ||
        $opacidadFondoLogin > 0.95
    ) {
        throw new Exception(
            "La opacidad del fondo del login no es válida."
        );
    }

    $datos["opacidad_fondo_login"] =
        $opacidadFondoLogin;

    if (
        $intervaloCarrusel === false
        ||
        !in_array(
            $intervaloCarrusel,
            [3000, 5000, 7000, 10000],
            true
        )
    ) {
        $intervaloCarrusel = 5000;
    }

    $datos["intervalo_carrusel"] =
        $intervaloCarrusel;

    $datos["metodos_pago"] =
        implode(
            ",",
            array_values(
                array_intersect(
                    $_POST["metodos_pago"]
                    ??
                    [],
                    [
                        "EFECTIVO",
                        "TRANSFERENCIA",
                        "DEPOSITO",
                        "YAPE",
                        "PLIN"
                    ]
                )
            )
        );

    foreach ($camposBooleanos as $campoBooleano) {
        $datos[$campoBooleano] =
            isset($_POST[$campoBooleano])
                ? 1
                : 0;
    }

    $columnas = $pdo->query(
        "SHOW COLUMNS FROM configuracion"
    )->fetchAll(
        PDO::FETCH_COLUMN
    );

    $permitidas = array_flip($columnas);

    $stmt = $pdo->query(
        "SELECT *
         FROM configuracion
         ORDER BY id_configuracion
         LIMIT 1"
    );

    $actual = $stmt->fetch(
        PDO::FETCH_ASSOC
    ) ?: [];

    $stmtTablaCarrusel = $pdo->query(
        "SHOW TABLES LIKE 'carrusel_login'"
    );

    if (!$stmtTablaCarrusel->fetchColumn()) {
        throw new Exception(
            "No existe la tabla carrusel_login. Importe el SQL actualizado del proyecto."
        );
    }

    $columnasCarrusel = $pdo->query(
        "SHOW COLUMNS FROM carrusel_login"
    )->fetchAll(PDO::FETCH_COLUMN);

    $columnasCarruselPermitidas = array_flip($columnasCarrusel);

    function guardarImagenCarrera(
        int $idCarrera,
        ?string $imagenActual
    ): ?string {

        if (
            !isset($_FILES["carrusel_imagen"])
            ||
            !isset($_FILES["carrusel_imagen"]["error"][$idCarrera])
            ||
            $_FILES["carrusel_imagen"]["error"][$idCarrera]
                ===
                UPLOAD_ERR_NO_FILE
        ) {
            return $imagenActual;
        }

        if (
            $_FILES["carrusel_imagen"]["error"][$idCarrera]
                !==
                UPLOAD_ERR_OK
        ) {
            throw new Exception(
                "No fue posible subir la imagen de la carrera."
            );
        }

        if (
            $_FILES["carrusel_imagen"]["size"][$idCarrera]
            >
            3 * 1024 * 1024
        ) {
            throw new Exception(
                "Una imagen de carrera supera los 3 MB."
            );
        }

        $temporal =
            $_FILES["carrusel_imagen"]["tmp_name"][$idCarrera];

        $finfo =
            new finfo(FILEINFO_MIME_TYPE);

        $mime =
            $finfo->file($temporal);

        $extensiones = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!isset($extensiones[$mime])) {
            throw new Exception(
                "Una imagen de carrera tiene un formato no permitido."
            );
        }

        $carpeta =
            __DIR__
            .
            "/../uploads/carrusel";

        if (
            !is_dir($carpeta)
            &&
            !mkdir($carpeta, 0775, true)
        ) {
            throw new Exception(
                "No fue posible crear la carpeta del carrusel."
            );
        }

        $nombre =
            "carrera_"
            .
            $idCarrera
            .
            "_"
            .
            date("YmdHis")
            .
            "_"
            .
            bin2hex(random_bytes(3))
            .
            "."
            .
            $extensiones[$mime];

        $destino =
            $carpeta
            .
            DIRECTORY_SEPARATOR
            .
            $nombre;

        if (
            !move_uploaded_file(
                $temporal,
                $destino
            )
        ) {
            throw new Exception(
                "No fue posible guardar una imagen del carrusel."
            );
        }

        if ($imagenActual) {

            $anterior =
                __DIR__
                .
                "/../"
                .
                ltrim(
                    str_replace(
                        "\\",
                        "/",
                        $imagenActual
                    ),
                    "/"
                );

            if (
                is_file($anterior)
                &&
                str_contains(
                    realpath($anterior) ?: "",
                    realpath($carpeta) ?: ""
                )
            ) {
                @unlink($anterior);
            }
        }

        return
            "uploads/carrusel/"
            .
            $nombre;
    }

    function guardarImagenConfiguracion(
        string $campo,
        string $prefijo,
        array $actual
    ): ?string {

        if (
            !isset($_FILES[$campo])
            ||
            $_FILES[$campo]["error"]
                ===
                UPLOAD_ERR_NO_FILE
        ) {
            return $actual[$campo] ?? null;
        }

        if (
            $_FILES[$campo]["error"]
                !==
                UPLOAD_ERR_OK
        ) {
            throw new Exception(
                "Ocurrió un error al subir "
                .
                $campo
                .
                "."
            );
        }

        if (
            $_FILES[$campo]["size"]
            >
            2 * 1024 * 1024
        ) {
            throw new Exception(
                "La imagen "
                .
                $campo
                .
                " supera los 2 MB."
            );
        }

        $finfo =
            new finfo(
                FILEINFO_MIME_TYPE
            );

        $mime = $finfo->file(
            $_FILES[$campo]["tmp_name"]
        );

        $extensiones = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (
            !isset(
                $extensiones[$mime]
            )
        ) {
            throw new Exception(
                "El formato de "
                .
                $campo
                .
                " no es válido."
            );
        }

        $carpeta =
            __DIR__
            .
            "/../uploads/configuracion";

        if (
            !is_dir($carpeta)
            &&
            !mkdir(
                $carpeta,
                0775,
                true
            )
        ) {
            throw new Exception(
                "No fue posible crear la carpeta de configuración."
            );
        }

        $nombre =
            $prefijo
            .
            "_"
            .
            date("YmdHis")
            .
            "."
            .
            $extensiones[$mime];

        $destino =
            $carpeta
            .
            DIRECTORY_SEPARATOR
            .
            $nombre;

        if (
            !move_uploaded_file(
                $_FILES[$campo]["tmp_name"],
                $destino
            )
        ) {
            throw new Exception(
                "No fue posible guardar "
                .
                $campo
                .
                "."
            );
        }

        $anterior =
            $actual[$campo]
            ??
            "";

        if ($anterior !== "") {

            $rutaAnterior =
                __DIR__
                .
                "/../"
                .
                ltrim(
                    str_replace(
                        "\\",
                        "/",
                        $anterior
                    ),
                    "/"
                );

            if (
                is_file($rutaAnterior)
                &&
                str_contains(
                    realpath($rutaAnterior) ?: "",
                    realpath($carpeta) ?: ""
                )
            ) {
                @unlink($rutaAnterior);
            }
        }

        return
            "uploads/configuracion/"
            .
            $nombre;
    }

    $datos["logo"] =
        guardarImagenConfiguracion(
            "logo",
            "logo",
            $actual
        );

    $datos["firma_director"] =
        guardarImagenConfiguracion(
            "firma_director",
            "firma_director",
            $actual
        );

    $datos["firma_presidente"] =
        guardarImagenConfiguracion(
            "firma_presidente",
            "firma_presidente",
            $actual
        );

    $datos["fondo_login"] =
        guardarImagenConfiguracion(
            "fondo_login",
            "fondo_login",
            $actual
        );

    $datos["puntaje_aprobatorio"] =
        $puntajeAprobatorio;

    $datos["vacantes_defecto"] =
        $vacantesDefecto;

    $datosFiltrados = [];

    foreach ($datos as $campo => $valor) {

        if (isset($permitidas[$campo])) {

            $datosFiltrados[$campo] =
                $valor !== ""
                    ? $valor
                    : null;
        }
    }

    if (!$datosFiltrados) {
        throw new Exception(
            "No existen campos compatibles para guardar."
        );
    }

    $idConfiguracion =
        $actual["id_configuracion"]
        ??
        null;

    $pdo->beginTransaction();

    if ($idConfiguracion) {

        $asignaciones = [];

        foreach (
            array_keys($datosFiltrados)
            as $campo
        ) {
            $asignaciones[] =
                "`"
                .
                $campo
                .
                "` = :"
                .
                $campo;
        }

        $sql =
            "UPDATE configuracion
             SET "
            .
            implode(
                ", ",
                $asignaciones
            )
            .
            " WHERE id_configuracion = :id_configuracion";

        $stmt = $pdo->prepare($sql);

        $datosFiltrados["id_configuracion"] =
            $idConfiguracion;

        $stmt->execute(
            array_combine(
                array_map(
                    fn($clave) =>
                        ":"
                        .
                        $clave,
                    array_keys($datosFiltrados)
                ),
                array_values($datosFiltrados)
            )
        );

    } else {

        $campos =
            array_keys($datosFiltrados);

        $sql =
            "INSERT INTO configuracion ("
            .
            implode(
                ", ",
                array_map(
                    fn($campo) =>
                        "`"
                        .
                        $campo
                        .
                        "`",
                    $campos
                )
            )
            .
            ") VALUES ("
            .
            implode(
                ", ",
                array_map(
                    fn($campo) =>
                        ":"
                        .
                        $campo,
                    $campos
                )
            )
            .
            ")";

        $stmt = $pdo->prepare($sql);

        $stmt->execute(
            array_combine(
                array_map(
                    fn($clave) =>
                        ":"
                        .
                        $clave,
                    array_keys($datosFiltrados)
                ),
                array_values($datosFiltrados)
            )
        );
    }

    $carruselRecibido =
        $_POST["carrusel"]
        ??
        [];

    foreach ($carruselRecibido as $idCarreraClave => $filaCarrusel) {

        $idCarrera =
            filter_var(
                $idCarreraClave,
                FILTER_VALIDATE_INT
            );

        if (!$idCarrera || $idCarrera <= 0) {
            continue;
        }

        $stmtCarrera = $pdo->prepare(
            "SELECT id_carrera
             FROM carreras
             WHERE id_carrera = ?
               AND estado = 1
             LIMIT 1"
        );

        $stmtCarrera->execute([
            $idCarrera
        ]);

        if (!$stmtCarrera->fetchColumn()) {
            continue;
        }

        $stmtActual = $pdo->prepare(
            "SELECT
                id_carrusel,
                imagen
             FROM carrusel_login
             WHERE id_carrera = ?
             LIMIT 1"
        );

        $stmtActual->execute([
            $idCarrera
        ]);

        $carruselActual =
            $stmtActual->fetch(
                PDO::FETCH_ASSOC
            )
            ?: [];

        if (!empty($filaCarrusel["eliminar"])) {

            if ($carruselActual) {

                $stmtEliminar = $pdo->prepare(
                    "DELETE FROM carrusel_login
                     WHERE id_carrusel = ?"
                );

                $stmtEliminar->execute([
                    $carruselActual["id_carrusel"]
                ]);

                $rutaEliminar =
                    __DIR__
                    .
                    "/../"
                    .
                    ltrim(
                        str_replace(
                            "\\",
                            "/",
                            $carruselActual["imagen"]
                        ),
                        "/"
                    );

                if (is_file($rutaEliminar)) {
                    @unlink($rutaEliminar);
                }
            }

            continue;
        }

        $imagen =
            guardarImagenCarrera(
                $idCarrera,
                $carruselActual["imagen"]
                ??
                null
            );

        // Si no existe imagen previa ni se subió una nueva,
        // no creamos un registro incompleto.
        if (!$imagen) {
            continue;
        }

        $descripcion = trim(
            (string) ($filaCarrusel["descripcion"] ?? "")
        );

        if (mb_strlen($descripcion, "UTF-8") > 500) {
            throw new Exception("La descripción de una carrera supera los 500 caracteres.");
        }

        $duracionCarrera = trim((string) ($filaCarrusel["duracion"] ?? "3 años"));
        $modalidadCarrera = trim((string) ($filaCarrusel["modalidad"] ?? "Presencial"));
        $turnoCarrera = trim((string) ($filaCarrusel["turno"] ?? "Diurno"));

        if (mb_strlen($duracionCarrera, "UTF-8") > 60 ||
            mb_strlen($modalidadCarrera, "UTF-8") > 60 ||
            mb_strlen($turnoCarrera, "UTF-8") > 60) {
            throw new Exception("Duración, modalidad o turno contienen demasiado texto.");
        }

        $orden =
            filter_var(
                $filaCarrusel["orden"]
                ??
                1,
                FILTER_VALIDATE_INT
            );

        if (!$orden || $orden < 1) {
            $orden = 1;
        }

        $activo =
            isset($filaCarrusel["activo"])
                ? 1
                : 0;

        $valoresCarrusel = [
            "titulo" => null,
            "descripcion" => $descripcion !== "" ? $descripcion : null,
            "imagen" => $imagen,
            "orden" => $orden,
            "activo" => $activo,
            "duracion" => $duracionCarrera,
            "modalidad" => $modalidadCarrera,
            "turno" => $turnoCarrera
        ];

        $valoresCarrusel = array_filter(
            $valoresCarrusel,
            static fn($valor, $columna) => isset($columnasCarruselPermitidas[$columna]),
            ARRAY_FILTER_USE_BOTH
        );

        if ($carruselActual) {
            $asignacionesCarrusel = [];
            foreach (array_keys($valoresCarrusel) as $columnaCarrusel) {
                $asignacionesCarrusel[] = "`{$columnaCarrusel}` = :{$columnaCarrusel}";
            }

            $sqlCarrusel = "UPDATE carrusel_login SET " .
                implode(", ", $asignacionesCarrusel) .
                " WHERE id_carrusel = :id_carrusel";

            $valoresCarrusel["id_carrusel"] = $carruselActual["id_carrusel"];
            $stmtActualizarCarrusel = $pdo->prepare($sqlCarrusel);
            $stmtActualizarCarrusel->execute($valoresCarrusel);
        } else {
            $valoresCarrusel = ["id_carrera" => $idCarrera] + $valoresCarrusel;
            $camposCarrusel = array_keys($valoresCarrusel);

            $sqlCarrusel = "INSERT INTO carrusel_login (`" .
                implode("`, `", $camposCarrusel) .
                "`) VALUES (:" .
                implode(", :", $camposCarrusel) .
                ")";

            $stmtInsertarCarrusel = $pdo->prepare($sqlCarrusel);
            $stmtInsertarCarrusel->execute($valoresCarrusel);
        }
    }

    $pdo->commit();

    $_SESSION["mensaje"] =
        "Configuración actualizada correctamente.";

    $_SESSION["csrf_configuracion"] =
        bin2hex(random_bytes(32));

    header(
        "Location: "
        .
        URL_BASE
        .
        "configuracion/index.php#portada_login"
    );

    exit();

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Guardar configuración: "
        .
        $error->getMessage()
    );

    $_SESSION["error"] = $error instanceof PDOException
        ? "No fue posible guardar la configuración por un problema con la base de datos. Revise el registro de errores."
        : $error->getMessage();

    header(
        "Location: "
        .
        URL_BASE
        .
        "configuracion/index.php#portada_login"
    );

    exit();
}