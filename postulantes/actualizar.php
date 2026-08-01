<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: postulantes/actualizar.php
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
        . URL_BASE
        . "postulantes/listar.php"
    );

    exit();
}

$pdo = Conexion::obtener();

$idPostulante = filter_input(
    INPUT_POST,
    "id_postulante",
    FILTER_VALIDATE_INT
);

if (!$idPostulante || $idPostulante <= 0) {

    $_SESSION["error"] =
        "El postulante seleccionado no es válido.";

    header(
        "Location: "
        . URL_BASE
        . "postulantes/listar.php"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Validar token CSRF
|--------------------------------------------------------------------------
*/

$tokenRecibido =
    (string) ($_POST["csrf_token"] ?? "");

$tokenSesion =
    (string) ($_SESSION["csrf_editar_postulante"] ?? "");

if (
    $tokenRecibido === ""
    || $tokenSesion === ""
    || !hash_equals($tokenSesion, $tokenRecibido)
) {

    $_SESSION["error"] =
        "La sesión del formulario venció. Recargue la página e intente nuevamente.";

    header(
        "Location: "
        . URL_BASE
        . "postulantes/editar.php?id="
        . $idPostulante
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Funciones auxiliares
|--------------------------------------------------------------------------
*/

function normalizarTexto(string $valor): string
{
    return preg_replace(
        '/\s+/u',
        ' ',
        trim($valor)
    ) ?? "";
}

function guardarFotoPostulante(
    string $archivoTemporal,
    string $rutaDestino
): void {

    if (!function_exists("imagecreatefromstring")) {
        throw new Exception(
            "La extensión GD de PHP no está habilitada."
        );
    }

    $contenido = file_get_contents($archivoTemporal);

    if ($contenido === false) {
        throw new Exception(
            "No fue posible leer la fotografía."
        );
    }

    $imagenOriginal = @imagecreatefromstring($contenido);

    if ($imagenOriginal === false) {
        throw new Exception(
            "La fotografía seleccionada está dañada."
        );
    }

    $anchoOriginal = imagesx($imagenOriginal);
    $altoOriginal = imagesy($imagenOriginal);

    if (
        $anchoOriginal <= 0
        || $altoOriginal <= 0
    ) {
        imagedestroy($imagenOriginal);

        throw new Exception(
            "Las dimensiones de la fotografía no son válidas."
        );
    }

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
        $anchoDestino / $altoDestino;

    $proporcionOriginal =
        $anchoOriginal / $altoOriginal;

    if ($proporcionOriginal > $proporcionDestino) {

        $altoRecorte = $altoOriginal;

        $anchoRecorte = (int) round(
            $altoOriginal * $proporcionDestino
        );

        $origenX = (int) round(
            ($anchoOriginal - $anchoRecorte) / 2
        );

        $origenY = 0;

    } else {

        $anchoRecorte = $anchoOriginal;

        $altoRecorte = (int) round(
            $anchoOriginal / $proporcionDestino
        );

        $origenX = 0;

        $origenY = (int) round(
            ($altoOriginal - $altoRecorte) / 2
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

    $guardada = imagejpeg(
        $imagenDestino,
        $rutaDestino,
        88
    );

    imagedestroy($imagenOriginal);
    imagedestroy($imagenDestino);

    if (!$guardada) {
        throw new Exception(
            "No fue posible guardar la nueva fotografía."
        );
    }
}

/*
|--------------------------------------------------------------------------
| Recibir y normalizar datos
|--------------------------------------------------------------------------
*/

$dni = preg_replace(
    '/\D+/',
    '',
    (string) ($_POST["dni"] ?? "")
) ?? "";

$apellidoPaterno = mb_strtoupper(
    normalizarTexto(
        (string) ($_POST["apellido_paterno"] ?? "")
    ),
    "UTF-8"
);

$apellidoMaterno = mb_strtoupper(
    normalizarTexto(
        (string) ($_POST["apellido_materno"] ?? "")
    ),
    "UTF-8"
);

$nombres = mb_strtoupper(
    normalizarTexto(
        (string) ($_POST["nombres"] ?? "")
    ),
    "UTF-8"
);

$fechaNacimiento =
    trim((string) ($_POST["fecha_nacimiento"] ?? ""));

$sexo =
    strtoupper(
        trim((string) ($_POST["sexo"] ?? ""))
    );

$correo =
    strtolower(
        trim((string) ($_POST["correo"] ?? ""))
    );

$celular =
    preg_replace(
        '/\D+/',
        '',
        (string) ($_POST["celular"] ?? "")
    ) ?? "";

$direccion =
    normalizarTexto(
        (string) ($_POST["direccion"] ?? "")
    );

$idCarrera = filter_input(
    INPUT_POST,
    "id_carrera",
    FILTER_VALIDATE_INT
);

$estado = strtoupper(
    trim(
        (string) (
            $_POST["estado_postulacion"]
            ?? ""
        )
    )
);

$rutaFotoNueva = "";
$nombreFotoNueva = "";
$rutaFotoTemporal = "";
$rutaFotoRespaldo = "";
$fotoFinalColocada = false;

try {

    /*
    |--------------------------------------------------------------------------
    | Obtener postulante actual
    |--------------------------------------------------------------------------
    */

    $stmtPostulante = $pdo->prepare(
        "SELECT
            id_postulante,
            dni,
            foto,
            id_carrera
         FROM postulantes
         WHERE id_postulante = ?
         LIMIT 1"
    );

    $stmtPostulante->execute([
        $idPostulante
    ]);

    $postulante = $stmtPostulante->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$postulante) {
        throw new Exception(
            "El postulante no fue encontrado."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validaciones
    |--------------------------------------------------------------------------
    */

    if (
        $dni === ""
        || $apellidoPaterno === ""
        || $apellidoMaterno === ""
        || $nombres === ""
        || $fechaNacimiento === ""
        || !in_array($sexo, ["M", "F"], true)
        || !$idCarrera
    ) {
        throw new Exception(
            "Complete todos los campos obligatorios."
        );
    }

    if (!preg_match('/^[0-9]{8}$/', $dni)) {
        throw new Exception(
            "El DNI debe contener exactamente 8 dígitos."
        );
    }

    $stmtDni = $pdo->prepare(
        "SELECT id_postulante
         FROM postulantes
         WHERE dni = ?
           AND id_postulante <> ?
         LIMIT 1"
    );

    $stmtDni->execute([
        $dni,
        $idPostulante
    ]);

    if ($stmtDni->fetchColumn()) {
        throw new Exception(
            "El DNI ingresado ya pertenece a otro postulante."
        );
    }

    if (
        mb_strlen($apellidoPaterno) < 2
        || mb_strlen($apellidoPaterno) > 80
        || mb_strlen($apellidoMaterno) < 2
        || mb_strlen($apellidoMaterno) > 80
        || mb_strlen($nombres) < 2
        || mb_strlen($nombres) > 150
    ) {
        throw new Exception(
            "Los nombres o apellidos no tienen una longitud válida."
        );
    }

    if (
        $correo !== ""
        && !filter_var(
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
        && !preg_match(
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

    $fechaObjeto = DateTime::createFromFormat(
        "Y-m-d",
        $fechaNacimiento
    );

    $erroresFecha = DateTime::getLastErrors();

    if (
        !$fechaObjeto
        || (
            is_array($erroresFecha)
            && (
                $erroresFecha["warning_count"] > 0
                || $erroresFecha["error_count"] > 0
            )
        )
        || $fechaObjeto->format("Y-m-d")
            !== $fechaNacimiento
    ) {
        throw new Exception(
            "La fecha de nacimiento no es válida."
        );
    }

    $fechaMinima = new DateTime("1900-01-01");

    if ($fechaObjeto < $fechaMinima) {
        throw new Exception(
            "La fecha de nacimiento no es válida."
        );
    }

    if ($fechaObjeto > new DateTime("today")) {
        throw new Exception(
            "La fecha de nacimiento no puede ser futura."
        );
    }

    $estadosPermitidos = [
        "REGISTRADO",
        "EVALUADO",
        "ADMITIDO",
        "NO ADMITIDO"
    ];

    if (!in_array($estado, $estadosPermitidos, true)) {
        throw new Exception(
            "El estado seleccionado no es válido."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verificar carrera y vacantes
    |--------------------------------------------------------------------------
    */

    $stmtCarrera = $pdo->prepare(
        "SELECT
            id_carrera,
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

    $cambioCarrera =
        (int) $postulante["id_carrera"]
        !==
        (int) $idCarrera;

    if ($cambioCarrera) {

        $vacantes =
            (int) ($carrera["vacantes"] ?? 0);

        if ($vacantes <= 0) {
            throw new Exception(
                "La carrera seleccionada no tiene vacantes configuradas."
            );
        }

        $stmtOcupados = $pdo->prepare(
            "SELECT COUNT(*)
             FROM postulantes
             WHERE id_carrera = ?
               AND id_postulante <> ?"
        );

        $stmtOcupados->execute([
            $idCarrera,
            $idPostulante
        ]);

        $ocupados =
            (int) $stmtOcupados->fetchColumn();

        if ($ocupados >= $vacantes) {
            throw new Exception(
                "La carrera seleccionada ya no tiene vacantes disponibles."
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Procesar nueva fotografía
    |--------------------------------------------------------------------------
    */

    $fotoFinal = trim(
        (string) ($postulante["foto"] ?? "")
    );

    if (
        isset($_FILES["foto"])
        && $_FILES["foto"]["error"]
            !== UPLOAD_ERR_NO_FILE
    ) {

        if (
            $_FILES["foto"]["error"]
            !== UPLOAD_ERR_OK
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
            (int) $_FILES["foto"]["size"]
            > 2 * 1024 * 1024
        ) {
            throw new Exception(
                "La fotografía no debe superar los 2 MB."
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
                "La fotografía debe estar en formato JPG, JPEG o PNG."
            );
        }

        $carpetaFotos =
            __DIR__ . "/../fotos";

        if (
            !is_dir($carpetaFotos)
            && !mkdir(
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

        $nombreFotoNueva =
            $dni
            . ".jpg";

        $rutaFotoNueva =
            $carpetaFotos
            . DIRECTORY_SEPARATOR
            . $nombreFotoNueva;

        $rutaFotoTemporal =
            $carpetaFotos
            . DIRECTORY_SEPARATOR
            . ".tmp_"
            . bin2hex(random_bytes(8))
            . ".jpg";

        guardarFotoPostulante(
            $_FILES["foto"]["tmp_name"],
            $rutaFotoTemporal
        );

        $fotoFinal = $nombreFotoNueva;
    }

    /*
    |--------------------------------------------------------------------------
    | Actualizar postulante
    |--------------------------------------------------------------------------
    */

    $pdo->beginTransaction();

    /*
     * Se bloquean las carreras involucradas durante la actualización
     * para reducir el riesgo de sobrepasar vacantes simultáneamente.
     */

    $idsCarreraBloqueo = array_values(
        array_unique([
            (int) $postulante["id_carrera"],
            (int) $idCarrera
        ])
    );

    sort($idsCarreraBloqueo);

    foreach ($idsCarreraBloqueo as $idCarreraBloqueo) {

        $stmtBloqueo = $pdo->prepare(
            "SELECT id_carrera
             FROM carreras
             WHERE id_carrera = ?
             FOR UPDATE"
        );

        $stmtBloqueo->execute([
            $idCarreraBloqueo
        ]);
    }

    if ($cambioCarrera) {

        $stmtVacantesFinal = $pdo->prepare(
            "SELECT
                c.vacantes,
                COUNT(p.id_postulante) AS ocupados
             FROM carreras c
             LEFT JOIN postulantes p
                ON p.id_carrera = c.id_carrera
               AND p.id_postulante <> ?
             WHERE c.id_carrera = ?
               AND c.estado = 1
             GROUP BY c.id_carrera, c.vacantes
             LIMIT 1"
        );

        $stmtVacantesFinal->execute([
            $idPostulante,
            $idCarrera
        ]);

        $vacantesFinales = $stmtVacantesFinal->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$vacantesFinales) {
            throw new Exception(
                "La carrera seleccionada ya no está disponible."
            );
        }

        if (
            (int) $vacantesFinales["ocupados"]
            >=
            (int) $vacantesFinales["vacantes"]
        ) {
            throw new Exception(
                "La carrera seleccionada ya no tiene vacantes disponibles."
            );
        }
    }

    $sql = "UPDATE postulantes
            SET
                dni = :dni,
                apellido_paterno = :apellido_paterno,
                apellido_materno = :apellido_materno,
                nombres = :nombres,
                fecha_nacimiento = :fecha_nacimiento,
                sexo = :sexo,
                correo = :correo,
                celular = :celular,
                direccion = :direccion,
                id_carrera = :id_carrera,
                estado_postulacion = :estado_postulacion,
                foto = :foto
            WHERE id_postulante = :id_postulante";

    $stmtActualizar = $pdo->prepare($sql);

    $stmtActualizar->execute([
        ":dni" => $dni,
        ":apellido_paterno" => $apellidoPaterno,
        ":apellido_materno" => $apellidoMaterno,
        ":nombres" => $nombres,
        ":fecha_nacimiento" => $fechaNacimiento,
        ":sexo" => $sexo,
        ":correo" =>
            $correo !== "" ? $correo : null,
        ":celular" =>
            $celular !== "" ? $celular : null,
        ":direccion" =>
            $direccion !== "" ? $direccion : null,
        ":id_carrera" => $idCarrera,
        ":estado_postulacion" => $estado,
        ":foto" =>
            $fotoFinal !== "" ? $fotoFinal : null,
        ":id_postulante" => $idPostulante
    ]);

    if ($nombreFotoNueva !== "") {

        if (is_file($rutaFotoNueva)) {
            $rutaFotoRespaldo = $rutaFotoNueva.".bak";
            @rename($rutaFotoNueva,$rutaFotoRespaldo);
        }

        if (!@rename($rutaFotoTemporal,$rutaFotoNueva)) {
            if ($rutaFotoRespaldo!=="" && is_file($rutaFotoRespaldo)){
                @rename($rutaFotoRespaldo,$rutaFotoNueva);
            }
            throw new Exception("No fue posible reemplazar la fotografía.");
        }

        $fotoFinalColocada=true;
        $rutaFotoTemporal="";
    }

    $pdo->commit();

    if ($rutaFotoRespaldo!=="" && is_file($rutaFotoRespaldo)){
        @unlink($rutaFotoRespaldo);
    }

    /*
    |--------------------------------------------------------------------------
    | Eliminar foto anterior si fue reemplazada
    |--------------------------------------------------------------------------
    */

    $fotoAnterior = trim(
        (string) ($postulante["foto"] ?? "")
    );

    if (
        $nombreFotoNueva !== ""
        && $fotoAnterior !== ""
        && $fotoAnterior !== $nombreFotoNueva
    ) {

        $rutaFotoAnterior =
            __DIR__
            . "/../fotos/"
            . basename($fotoAnterior);

        $rutaFotoAnteriorReal =
            realpath($rutaFotoAnterior);

        $carpetaFotosReal =
            realpath(__DIR__ . "/../fotos");

        if (
            $rutaFotoAnteriorReal !== false
            && $carpetaFotosReal !== false
            && str_starts_with(
                $rutaFotoAnteriorReal,
                $carpetaFotosReal
                . DIRECTORY_SEPARATOR
            )
            && is_file($rutaFotoAnteriorReal)
        ) {
            @unlink($rutaFotoAnteriorReal);
        }
    }

    $_SESSION["csrf_editar_postulante"] =
        bin2hex(random_bytes(32));

    $_SESSION["mensaje"] =
        "Postulante actualizado correctamente.";

    header(
        "Location: "
        . URL_BASE
        . "postulantes/listar.php"
    );

    exit();

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($rutaFotoTemporal!=="" && is_file($rutaFotoTemporal)){
        @unlink($rutaFotoTemporal);
    }

    if ($fotoFinalColocada && $rutaFotoNueva!=="" && is_file($rutaFotoNueva)){
        @unlink($rutaFotoNueva);
    }

    if ($rutaFotoRespaldo!=="" && is_file($rutaFotoRespaldo)){
        @rename($rutaFotoRespaldo,$rutaFotoNueva);
    }

    error_log(
        "Error al actualizar postulante: "
        . $error->getMessage()
    );

    $_SESSION["error"] =
        $error instanceof PDOException
            ? "No se pudo actualizar el postulante. Verifique los datos e intente nuevamente."
            : $error->getMessage();

    header(
        "Location: "
        . URL_BASE
        . "postulantes/editar.php?id="
        . $idPostulante
    );

    exit();
}