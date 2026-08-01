<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: configuracion/diagnostico.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

$pdo = Conexion::obtener();

$pruebas = [];

function agregarPrueba(
    array &$pruebas,
    string $nombre,
    bool $correcto,
    string $detalle
): void {

    $pruebas[] = [
        "nombre" => $nombre,
        "correcto" => $correcto,
        "detalle" => $detalle
    ];
}


function verificarOCrearCarpeta(
    array &$pruebas,
    string $nombre,
    string $ruta
): void {

    $creada = false;

    if (!is_dir($ruta)) {

        try {

            $creada =
                mkdir(
                    $ruta,
                    0775,
                    true
                );

        } catch (Throwable $error) {

            error_log(
                "Diagnóstico - carpeta "
                . $nombre
                . ": "
                . $error->getMessage()
            );
        }
    }

    clearstatcache(true, $ruta);

    $existe = is_dir($ruta);
    $escribible =
        $existe
        && is_writable($ruta);

    if ($existe && $escribible) {

        agregarPrueba(
            $pruebas,
            "Carpeta " . $nombre,
            true,
            $creada
                ? "Fue creada automáticamente y permite escritura."
                : "Existe y permite escritura."
        );

        return;
    }

    if ($existe) {

        agregarPrueba(
            $pruebas,
            "Carpeta " . $nombre,
            false,
            "Existe, pero no permite escritura."
        );

        return;
    }

    agregarPrueba(
        $pruebas,
        "Carpeta " . $nombre,
        false,
        "No existe y no pudo crearse automáticamente."
    );
}

try {

    $pdo->query("SELECT 1");

    agregarPrueba(
        $pruebas,
        "Base de datos",
        true,
        "Conexión correcta."
    );

} catch (Throwable $error) {

    agregarPrueba(
        $pruebas,
        "Base de datos",
        false,
        $error->getMessage()
    );
}

$tablasRequeridas = [
    "configuracion",
    "postulantes",
    "carreras",
    "examenes",
    "pagos",
    "usuarios",
    "roles",
    "permisos",
    "rol_permisos",
    "auditoria",
    "carrusel_login",
    "personas_demo"
];

$stmtTabla = $pdo->prepare(
    "SELECT COUNT(*)
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = ?"
);

foreach ($tablasRequeridas as $tabla) {

    try {

        $stmtTabla->execute([
            $tabla
        ]);

        $existe =
            (int) $stmtTabla->fetchColumn() > 0;

        agregarPrueba(
            $pruebas,
            "Tabla " . $tabla,
            $existe,
            $existe
                ? "Disponible."
                : "No encontrada."
        );

    } catch (Throwable $error) {

        error_log(
            "Diagnóstico - tabla "
            . $tabla
            . ": "
            . $error->getMessage()
        );

        agregarPrueba(
            $pruebas,
            "Tabla " . $tabla,
            false,
            "No fue posible comprobar esta tabla."
        );
    }
}

$carpetas = [
    "Fotos" =>
        __DIR__
        . "/../fotos",

    "Configuración" =>
        __DIR__
        . "/../uploads/configuracion",

    "Carrusel" =>
        __DIR__
        . "/../uploads/carrusel",

    "Recibos" =>
        __DIR__
        . "/../uploads/recibos"
];

foreach ($carpetas as $nombre => $ruta) {

    verificarOCrearCarpeta(
        $pruebas,
        $nombre,
        $ruta
    );
}

$extensionesRequeridas = [
    "pdo_mysql" => "PDO MySQL",
    "fileinfo" => "Fileinfo",
    "mbstring" => "Mbstring",
    "json" => "JSON",
    "gd" => "GD"
];

foreach (
    $extensionesRequeridas
    as $extension => $nombreExtension
) {

    $activa = extension_loaded($extension);

    agregarPrueba(
        $pruebas,
        "Extensión " . $nombreExtension,
        $activa,
        $activa
            ? "Disponible."
            : "No está habilitada en PHP."
    );
}

$versionPhpCorrecta =
    version_compare(
        PHP_VERSION,
        "8.1.0",
        ">="
    );

agregarPrueba(
    $pruebas,
    "Versión de PHP",
    $versionPhpCorrecta,
    "Versión detectada: " . PHP_VERSION
);

$totalCorrectas = 0;
$totalErrores = 0;

foreach ($pruebas as $pruebaResumen) {

    if ($pruebaResumen["correcto"]) {
        $totalCorrectas++;
    } else {
        $totalErrores++;
    }
}

require __DIR__ . "/../includes/header.php";

?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>
                Diagnóstico del sistema
            </h2>

            <p class="text-muted mb-1">
                Revisión de componentes principales.
            </p>

            <small class="text-muted">
                Las carpetas faltantes se crean automáticamente cuando es posible.
            </small>

        </div>

        <a
            href="<?= URL_BASE ?>configuracion/index.php"
            class="btn btn-secondary"
        >
            Volver
        </a>

    </div>

    <?php if ($totalErrores === 0): ?>

        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            El diagnóstico no encontró errores críticos.
        </div>

    <?php else: ?>

        <div class="alert alert-warning">
            <i class="fa-solid fa-triangle-exclamation"></i>
            Se encontraron <?= $totalErrores ?> componente(s) que requieren revisión.
        </div>

    <?php endif; ?>

    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Pruebas ejecutadas
                    </small>

                    <h3 class="mb-0">
                        <?= count($pruebas) ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Correctas
                    </small>

                    <h3 class="mb-0 text-success">
                        <?= $totalCorrectas ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Errores
                    </small>

                    <h3 class="mb-0 <?= $totalErrores > 0 ? "text-danger" : "text-success" ?>">
                        <?= $totalErrores ?>
                    </h3>

                </div>

            </div>

        </div>

    </div>

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered align-middle">

                    <thead>

                        <tr>

                            <th>Componente</th>
                            <th>Estado</th>
                            <th>Detalle</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($pruebas as $prueba): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars((string) $prueba["nombre"], ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>

                                <span
                                    class="badge <?= $prueba["correcto"]
                                        ? "bg-success"
                                        : "bg-danger"
                                    ?>"
                                >
                                    <?= $prueba["correcto"]
                                        ? "CORRECTO"
                                        : "ERROR"
                                    ?>
                                </span>

                            </td>

                            <td>
                                <?= htmlspecialchars((string) $prueba["detalle"], ENT_QUOTES, "UTF-8") ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . "/../includes/footer.php"; ?>