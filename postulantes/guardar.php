<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/guardar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

administradorDocente();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/registrar.php"
    );

    exit();
}

$tokenRecibido = (string) ($_POST["csrf_token"] ?? "");

if (
    empty($_SESSION["csrf_postulante"])
    || $tokenRecibido === ""
    || !hash_equals(
        (string) $_SESSION["csrf_postulante"],
        $tokenRecibido
    )
) {
    $_SESSION["error"] =
        "La sesión del formulario venció. Recargue la página e intente nuevamente.";

    header(
        "Location: "
        . URL_BASE
        . "postulantes/registrar.php"
    );

    exit();
}

$pdo = Conexion::obtener();

$nombreFoto = null;
$rutaFotoNueva = "";
$rutaFotoTemporal = "";
$rutaFotoRespaldo = "";
$fotoFinalColocada = false;

/*
|--------------------------------------------------------------------------
| Recibir datos
|--------------------------------------------------------------------------
*/

$normalizarEspacios = static function (string $valor): string {
    return preg_replace('/\s+/u', ' ', trim($valor)) ?? "";
};

$dni = preg_replace(
    '/\D+/',
    '',
    (string) ($_POST["dni"] ?? "")
) ?? "";

$apellidoPaterno = mb_strtoupper(
    $normalizarEspacios(
        (string) ($_POST["apellido_paterno"] ?? "")
    ),
    "UTF-8"
);

$apellidoMaterno = mb_strtoupper(
    $normalizarEspacios(
        (string) ($_POST["apellido_materno"] ?? "")
    ),
    "UTF-8"
);

$nombres = mb_strtoupper(
    $normalizarEspacios(
        (string) ($_POST["nombres"] ?? "")
    ),
    "UTF-8"
);

$fechaNacimiento =
    trim((string) ($_POST["fecha_nacimiento"] ?? ""));

$sexo = strtoupper(
    trim((string) ($_POST["sexo"] ?? ""))
);

$correo = mb_strtolower(
    trim((string) ($_POST["correo"] ?? "")),
    "UTF-8"
);

$celular = preg_replace(
    '/\D+/',
    '',
    (string) ($_POST["celular"] ?? "")
) ?? "";

$direccion = $normalizarEspacios(
    (string) ($_POST["direccion"] ?? "")
);

$idCarrera = filter_input(
    INPUT_POST,
    "id_carrera",
    FILTER_VALIDATE_INT
);

/*
|--------------------------------------------------------------------------
| Validaciones
|--------------------------------------------------------------------------
*/

try {

    if (!preg_match('/^[0-9]{8}$/', $dni)) {

        throw new Exception(
            "El DNI debe contener exactamente 8 dígitos."
        );
    }

    if (
        $apellidoPaterno === ""
        ||
        $apellidoMaterno === ""
        ||
        $nombres === ""
        ||
        $fechaNacimiento === ""
        ||
        !in_array(
            $sexo,
            ["M", "F"],
            true
        )
        ||
        !$idCarrera
        ||
        $idCarrera < 1
    ) {

        throw new Exception(
            "Complete todos los campos obligatorios."
        );
    }

    if (
        mb_strlen($apellidoPaterno) > 80
        ||
        mb_strlen($apellidoMaterno) > 80
        ||
        mb_strlen($nombres) > 150
    ) {

        throw new Exception(
            "Los nombres o apellidos superan la longitud permitida."
        );
    }

    if (
        $correo !== ""
        &&
        !filter_var(
            $correo,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        throw new Exception(
            "El correo electrónico no es válido."
        );
    }

    if (mb_strlen($correo) > 150) {

        throw new Exception(
            "El correo electrónico es demasiado largo."
        );
    }

    if (
        $celular !== ""
        &&
        !preg_match(
            '/^[0-9]{9}$/',
            $celular
        )
    ) {

        throw new Exception(
            "El celular debe contener exactamente 9 dígitos."
        );
    }

    if (mb_strlen($direccion) > 255) {

        throw new Exception(
            "La dirección es demasiado larga."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validar fecha
    |--------------------------------------------------------------------------
    */

    $fechaObjeto = DateTime::createFromFormat(
        "Y-m-d",
        $fechaNacimiento
    );

    $erroresFecha = DateTime::getLastErrors();

    if (
        !$fechaObjeto
        ||
        (
            is_array($erroresFecha)
            &&
            (
                $erroresFecha["warning_count"] > 0
                ||
                $erroresFecha["error_count"] > 0
            )
        )
        ||
        $fechaObjeto->format("Y-m-d")
            !==
            $fechaNacimiento
    ) {

        throw new Exception(
            "La fecha de nacimiento no es válida."
        );
    }

    if ($fechaObjeto > new DateTime("today")) {

        throw new Exception(
            "La fecha de nacimiento no puede ser futura."
        );
    }

    $fechaMinima = new DateTime("1900-01-01");

    if ($fechaObjeto < $fechaMinima) {

        throw new Exception(
            "La fecha de nacimiento no es válida."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verificar DNI duplicado
    |--------------------------------------------------------------------------
    */

    $stmtDni = $pdo->prepare(
        "SELECT COUNT(*)
         FROM postulantes
         WHERE dni = ?"
    );

    $stmtDni->execute([
        $dni
    ]);

    if (
        (int) $stmtDni->fetchColumn()
        > 0
    ) {

        throw new Exception(
            "Ya existe un postulante registrado con ese DNI."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verificar carrera
    |--------------------------------------------------------------------------
    */

    $stmtCarrera = $pdo->prepare(
        "SELECT
            id_carrera,
            nombre,
            vacantes
         FROM carreras
         WHERE id_carrera = ?
           AND estado = 1
         LIMIT 1"
    );

    $stmtCarrera->execute([
        $idCarrera
    ]);

    $carrera = $stmtCarrera->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$carrera) {
        throw new Exception(
            "La carrera seleccionada no existe o está inactiva."
        );
    }

    if ((int) $carrera["vacantes"] < 1) {
        throw new Exception(
            "La carrera seleccionada no tiene vacantes configuradas."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Procesar fotografía
    |--------------------------------------------------------------------------
    | La imagen capturada con la cámara tiene prioridad sobre el archivo.
    | Siempre se guarda como DNI.jpg.
    |--------------------------------------------------------------------------
    */

    $fotoCamara = trim(
        $_POST["foto_camara"]
        ?? ""
    );


    if (!extension_loaded("mbstring")) {

        throw new Exception(
            "La extensión Mbstring de PHP no está habilitada."
        );
    }

    if (
        (
            $fotoCamara !== ""
            ||
            (
                isset($_FILES["foto"])
                &&
                $_FILES["foto"]["error"]
                    !==
                    UPLOAD_ERR_NO_FILE
            )
        )
        &&
        !function_exists("imagecreatefromstring")
    ) {

        throw new Exception(
            "La extensión GD de PHP no está habilitada."
        );
    }

    $carpetaFotos =
        __DIR__
        .
        "/../fotos";

    if (
        !is_dir($carpetaFotos)
        &&
        !mkdir(
            $carpetaFotos,
            0775,
            true
        )
    ) {

        throw new Exception(
            "No se pudo crear la carpeta de fotografías."
        );
    }

    if (!is_writable($carpetaFotos)) {

        throw new Exception(
            "La carpeta de fotografías no tiene permisos de escritura."
        );
    }

    $nombreFoto =
        $dni
        . ".jpg";

    $rutaFotoNueva =
        $carpetaFotos
        . DIRECTORY_SEPARATOR
        . $nombreFoto;

    $rutaFotoTemporal =
        $carpetaFotos
        . DIRECTORY_SEPARATOR
        . ".tmp_"
        . $dni
        . "_"
        . bin2hex(random_bytes(8))
        . ".jpg";

    if ($fotoCamara !== "") {

        if (
            !preg_match(
                '#^data:image/(jpeg|jpg|png);base64,#i',
                $fotoCamara
            )
        ) {

            throw new Exception(
                "La fotografía capturada no tiene un formato válido."
            );
        }

        $contenidoBase64 = preg_replace(
            '#^data:image/(jpeg|jpg|png);base64,#i',
            "",
            $fotoCamara
        );

        $contenidoBase64 = str_replace(
            " ",
            "+",
            $contenidoBase64
        );

        $contenidoImagen = base64_decode(
            $contenidoBase64,
            true
        );

        if ($contenidoImagen === false) {

            throw new Exception(
                "No fue posible procesar la fotografía capturada."
            );
        }

        if (
            strlen($contenidoImagen)
            >
            5 * 1024 * 1024
        ) {

            throw new Exception(
                "La fotografía capturada es demasiado grande."
            );
        }

        $informacionImagen =
            @getimagesizefromstring(
                $contenidoImagen
            );

        if (
            $informacionImagen === false
            || empty($informacionImagen[0])
            || empty($informacionImagen[1])
            || $informacionImagen[0] > 8000
            || $informacionImagen[1] > 8000
        ) {

            throw new Exception(
                "La fotografía capturada tiene dimensiones no permitidas."
            );
        }

        $imagenOriginal = @imagecreatefromstring(
            $contenidoImagen
        );

        if ($imagenOriginal === false) {

            throw new Exception(
                "La fotografía capturada está dañada."
            );
        }

        $anchoOriginal = imagesx(
            $imagenOriginal
        );

        $altoOriginal = imagesy(
            $imagenOriginal
        );

        $anchoDestino = 600;
        $altoDestino = 720;

        $imagenDestino = imagecreatetruecolor(
            $anchoDestino,
            $altoDestino
        );

        if ($imagenDestino === false) {

            imagedestroy($imagenOriginal);

            throw new Exception(
                "No fue posible preparar la fotografía."
            );
        }

        $proporcionDestino =
            $anchoDestino
            /
            $altoDestino;

        $proporcionOriginal =
            $anchoOriginal
            /
            $altoOriginal;

        if (
            $proporcionOriginal
            >
            $proporcionDestino
        ) {

            $altoRecorte =
                $altoOriginal;

            $anchoRecorte =
                (int) round(
                    $altoOriginal
                    *
                    $proporcionDestino
                );

            $origenX =
                (int) round(
                    (
                        $anchoOriginal
                        -
                        $anchoRecorte
                    )
                    /
                    2
                );

            $origenY = 0;

        } else {

            $anchoRecorte =
                $anchoOriginal;

            $altoRecorte =
                (int) round(
                    $anchoOriginal
                    /
                    $proporcionDestino
                );

            $origenX = 0;

            $origenY =
                (int) round(
                    (
                        $altoOriginal
                        -
                        $altoRecorte
                    )
                    /
                    2
                );
        }

        $fondoBlanco = imagecolorallocate(
            $imagenDestino,
            255,
            255,
            255
        );

        imagefill(
            $imagenDestino,
            0,
            0,
            $fondoBlanco
        );

        imagecopyresampled(
            $imagenDestino,
            $imagenOriginal,
            0,
            0,
            $origenX,
            $origenY,
            $anchoDestino,
            $altoDestino,
            $anchoRecorte,
            $altoRecorte
        );

        if (
            !imagejpeg(
                $imagenDestino,
                $rutaFotoTemporal,
                88
            )
        ) {

            imagedestroy($imagenOriginal);
            imagedestroy($imagenDestino);

            throw new Exception(
                "No fue posible guardar la fotografía capturada."
            );
        }

        imagedestroy($imagenOriginal);
        imagedestroy($imagenDestino);

    } elseif (
        isset($_FILES["foto"])
        &&
        $_FILES["foto"]["error"]
            !==
            UPLOAD_ERR_NO_FILE
    ) {

        if (
            $_FILES["foto"]["error"]
            !==
            UPLOAD_ERR_OK
        ) {

            throw new Exception(
                "Ocurrió un error al subir la fotografía."
            );
        }

        if (
            !is_uploaded_file(
                $_FILES["foto"]["tmp_name"]
            )
        ) {

            throw new Exception(
                "El archivo recibido no es válido."
            );
        }

        if (
            (int) $_FILES["foto"]["size"] <= 0
            ||
            (int) $_FILES["foto"]["size"]
            >
            2 * 1024 * 1024
        ) {

            throw new Exception(
                "La fotografía no debe superar los 2 MB."
            );
        }

        if (!class_exists("finfo")) {

            throw new Exception(
                "La extensión Fileinfo de PHP no está habilitada."
            );
        }

        $finfo = new finfo(
            FILEINFO_MIME_TYPE
        );

        $tipoMime = $finfo->file(
            $_FILES["foto"]["tmp_name"]
        );

        if (
            !in_array(
                $tipoMime,
                [
                    "image/jpeg",
                    "image/png"
                ],
                true
            )
        ) {

            throw new Exception(
                "La fotografía debe ser JPG, JPEG o PNG."
            );
        }

        $contenidoImagen = file_get_contents(
            $_FILES["foto"]["tmp_name"]
        );

        if ($contenidoImagen === false) {

            throw new Exception(
                "No fue posible leer la fotografía."
            );
        }

        $informacionImagen =
            @getimagesizefromstring(
                $contenidoImagen
            );

        if (
            $informacionImagen === false
            || empty($informacionImagen[0])
            || empty($informacionImagen[1])
            || $informacionImagen[0] > 8000
            || $informacionImagen[1] > 8000
        ) {

            throw new Exception(
                "La fotografía seleccionada tiene dimensiones no permitidas."
            );
        }

        $imagenOriginal = @imagecreatefromstring(
            $contenidoImagen
        );

        if ($imagenOriginal === false) {

            throw new Exception(
                "La fotografía seleccionada está dañada."
            );
        }

        $anchoOriginal = imagesx(
            $imagenOriginal
        );

        $altoOriginal = imagesy(
            $imagenOriginal
        );

        $anchoDestino = 600;
        $altoDestino = 720;

        $imagenDestino = imagecreatetruecolor(
            $anchoDestino,
            $altoDestino
        );

        $proporcionDestino =
            $anchoDestino
            /
            $altoDestino;

        $proporcionOriginal =
            $anchoOriginal
            /
            $altoOriginal;

        if (
            $proporcionOriginal
            >
            $proporcionDestino
        ) {

            $altoRecorte =
                $altoOriginal;

            $anchoRecorte =
                (int) round(
                    $altoOriginal
                    *
                    $proporcionDestino
                );

            $origenX =
                (int) round(
                    (
                        $anchoOriginal
                        -
                        $anchoRecorte
                    )
                    /
                    2
                );

            $origenY = 0;

        } else {

            $anchoRecorte =
                $anchoOriginal;

            $altoRecorte =
                (int) round(
                    $anchoOriginal
                    /
                    $proporcionDestino
                );

            $origenX = 0;

            $origenY =
                (int) round(
                    (
                        $altoOriginal
                        -
                        $altoRecorte
                    )
                    /
                    2
                );
        }

        $fondoBlanco = imagecolorallocate(
            $imagenDestino,
            255,
            255,
            255
        );

        imagefill(
            $imagenDestino,
            0,
            0,
            $fondoBlanco
        );

        imagecopyresampled(
            $imagenDestino,
            $imagenOriginal,
            0,
            0,
            $origenX,
            $origenY,
            $anchoDestino,
            $altoDestino,
            $anchoRecorte,
            $altoRecorte
        );

        if (
            !imagejpeg(
                $imagenDestino,
                $rutaFotoTemporal,
                88
            )
        ) {

            imagedestroy($imagenOriginal);
            imagedestroy($imagenDestino);

            throw new Exception(
                "No fue posible guardar la fotografía."
            );
        }

        imagedestroy($imagenOriginal);
        imagedestroy($imagenDestino);

    } else {

        $nombreFoto = null;
        $rutaFotoNueva = "";
    }

    if (
        $nombreFoto !== null
        &&
        (
            $rutaFotoTemporal === ""
            ||
            !is_file($rutaFotoTemporal)
            ||
            filesize($rutaFotoTemporal) === 0
        )
    ) {

        throw new Exception(
            "No fue posible preparar la fotografía para guardarla."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar postulante
    |--------------------------------------------------------------------------
    */

    $pdo->beginTransaction();

    /*
    |--------------------------------------------------------------------------
    | Verificaciones finales dentro de la transacción
    |--------------------------------------------------------------------------
    | Se repiten bajo bloqueo para evitar duplicados y sobrepasar vacantes
    | cuando dos registros se procesan al mismo tiempo.
    */

    $stmtDniBloqueado = $pdo->prepare(
        "SELECT id_postulante
         FROM postulantes
         WHERE dni = ?
         LIMIT 1
         FOR UPDATE"
    );

    $stmtDniBloqueado->execute([
        $dni
    ]);

    if ($stmtDniBloqueado->fetchColumn() !== false) {
        throw new Exception(
            "Ya existe un postulante registrado con ese DNI."
        );
    }

    $stmtCarreraBloqueada = $pdo->prepare(
        "SELECT
            nombre,
            vacantes
         FROM carreras
         WHERE id_carrera = ?
           AND estado = 1
         LIMIT 1
         FOR UPDATE"
    );

    $stmtCarreraBloqueada->execute([
        $idCarrera
    ]);

    $carreraBloqueada = $stmtCarreraBloqueada->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$carreraBloqueada) {
        throw new Exception(
            "La carrera seleccionada dejó de estar disponible."
        );
    }

    $stmtInscritos = $pdo->prepare(
        "SELECT COUNT(*)
         FROM postulantes
         WHERE id_carrera = ?
           AND estado_postulacion <> 'ANULADO'"
    );

    $stmtInscritos->execute([
        $idCarrera
    ]);

    $totalInscritos =
        (int) $stmtInscritos->fetchColumn();

    $vacantesDisponibles =
        (int) $carreraBloqueada["vacantes"]
        - $totalInscritos;

    if ($vacantesDisponibles <= 0) {
        throw new Exception(
            "La carrera seleccionada ya no tiene vacantes disponibles."
        );
    }

    $sql = "INSERT INTO postulantes
            (
                dni,
                apellido_paterno,
                apellido_materno,
                nombres,
                fecha_nacimiento,
                sexo,
                correo,
                celular,
                direccion,
                id_carrera,
                foto,
                estado_postulacion
            )
            VALUES
            (
                :dni,
                :apellido_paterno,
                :apellido_materno,
                :nombres,
                :fecha_nacimiento,
                :sexo,
                :correo,
                :celular,
                :direccion,
                :id_carrera,
                :foto,
                'REGISTRADO'
            )";

    $stmtInsertar = $pdo->prepare($sql);

    $stmtInsertar->execute([
        ":dni" => $dni,
        ":apellido_paterno" =>
            $apellidoPaterno,
        ":apellido_materno" =>
            $apellidoMaterno,
        ":nombres" => $nombres,
        ":fecha_nacimiento" =>
            $fechaNacimiento,
        ":sexo" => $sexo,
        ":correo" =>
            $correo !== ""
                ? $correo
                : null,
        ":celular" =>
            $celular !== ""
                ? $celular
                : null,
        ":direccion" =>
            $direccion !== ""
                ? $direccion
                : null,
        ":id_carrera" => $idCarrera,
        ":foto" => $nombreFoto
    ]);

    $idPostulante =
        (int) $pdo->lastInsertId();

    $codigoPostulante =
        "ADM-"
        .
        date("Y")
        .
        "-"
        .
        str_pad(
            (string) $idPostulante,
            6,
            "0",
            STR_PAD_LEFT
        );

    $stmtCodigo = $pdo->prepare(
        "UPDATE postulantes
         SET codigo_postulante = ?
         WHERE id_postulante = ?"
    );

    $stmtCodigo->execute([
        $codigoPostulante,
        $idPostulante
    ]);

    if ($stmtCodigo->rowCount() !== 1) {

        throw new Exception(
            "No fue posible asignar el código del postulante."
        );
    }

    if ($nombreFoto !== null) {

        if (is_file($rutaFotoNueva)) {

            $rutaFotoRespaldo =
                $rutaFotoNueva
                . ".bak_"
                . bin2hex(random_bytes(6));

            if (
                !rename(
                    $rutaFotoNueva,
                    $rutaFotoRespaldo
                )
            ) {

                throw new Exception(
                    "No fue posible respaldar la fotografía anterior."
                );
            }
        }

        if (
            !rename(
                $rutaFotoTemporal,
                $rutaFotoNueva
            )
        ) {

            if (
                $rutaFotoRespaldo !== ""
                &&
                is_file($rutaFotoRespaldo)
            ) {
                @rename(
                    $rutaFotoRespaldo,
                    $rutaFotoNueva
                );
            }

            throw new Exception(
                "No fue posible colocar la fotografía definitiva."
            );
        }

        $fotoFinalColocada = true;
        $rutaFotoTemporal = "";
    }

    $pdo->commit();

    if (
        $rutaFotoRespaldo !== ""
        &&
        is_file($rutaFotoRespaldo)
    ) {
        @unlink($rutaFotoRespaldo);
        $rutaFotoRespaldo = "";
    }

    $_SESSION["csrf_postulante"] =
        bin2hex(random_bytes(32));

    unset($_SESSION["old_postulante"]);

    $_SESSION["mensaje"] =
        "Postulante registrado correctamente. Código: "
        .
        $codigoPostulante;

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/listar.php"
    );

    exit();

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();
    }

    if (
        $rutaFotoTemporal !== ""
        &&
        is_file($rutaFotoTemporal)
    ) {
        @unlink($rutaFotoTemporal);
    }

    if (
        $fotoFinalColocada
        &&
        $rutaFotoNueva !== ""
        &&
        is_file($rutaFotoNueva)
    ) {
        @unlink($rutaFotoNueva);
    }

    if (
        $rutaFotoRespaldo !== ""
        &&
        is_file($rutaFotoRespaldo)
    ) {

        if (
            $rutaFotoNueva !== ""
            &&
            is_file($rutaFotoNueva)
        ) {
            @unlink($rutaFotoNueva);
        }

        @rename(
            $rutaFotoRespaldo,
            $rutaFotoNueva
        );
    }

    $_SESSION["old_postulante"] = [
        "dni" => $dni,
        "apellido_paterno" => $apellidoPaterno,
        "apellido_materno" => $apellidoMaterno,
        "nombres" => $nombres,
        "fecha_nacimiento" => $fechaNacimiento,
        "sexo" => $sexo,
        "correo" => $correo,
        "celular" => $celular,
        "direccion" => $direccion,
        "id_carrera" => $idCarrera
    ];

    error_log(
        "Error al registrar postulante: "
        .
        $error->getMessage()
    );

    if (
        $error instanceof PDOException
        && $error->getCode() === "23000"
    ) {
        $_SESSION["error"] =
            "No se pudo registrar porque el DNI o el código ya existe.";
    } elseif ($error instanceof PDOException) {
        $_SESSION["error"] =
            "No se pudo registrar el postulante. Verifique los datos e intente nuevamente.";
    } else {
        $_SESSION["error"] =
            $error->getMessage();
    }

    header(
        "Location: "
        .
        URL_BASE
        .
        "postulantes/registrar.php"
    );

    exit();
}