<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_carreras/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

function eReporteCarrera(string $texto): string
{
    return htmlspecialchars(
        $texto,
        ENT_QUOTES,
        "UTF-8"
    );
}

try {

    $carreras = $pdo->query(
        "SELECT
            c.id_carrera,
            c.codigo,
            c.nombre,
            c.vacantes,
            c.estado,
            COUNT(DISTINCT p.id_postulante) AS total_postulantes,
            COUNT(DISTINCT e.id_examen) AS total_evaluados,
            SUM(
                CASE
                    WHEN p.estado_postulacion = 'ADMITIDO'
                    THEN 1
                    ELSE 0
                END
            ) AS total_admitidos
         FROM carreras c
         LEFT JOIN postulantes p
            ON p.id_carrera = c.id_carrera
         LEFT JOIN examenes e
            ON e.id_postulante = p.id_postulante
         WHERE c.estado = 1
         GROUP BY
            c.id_carrera,
            c.codigo,
            c.nombre,
            c.vacantes,
            c.estado
         ORDER BY c.codigo ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Reportes por carrera: "
        .
        $error->getMessage()
    );

    $carreras = [];

    $_SESSION["error"] =
        "No fue posible cargar las carreras.";
}

include __DIR__ . "/../includes/header.php";

?>

<link
    rel="stylesheet"
    href="<?= URL_BASE ?>assets/css/reportes-carreras.css?v=<?= filemtime(__DIR__ . '/../assets/css/reportes-carreras.css') ?>"
>

<section class="career-reports-page">

    <header class="career-reports-header">

        <div>

            <h1>
                Reportes por Carrera
            </h1>

            <p>
                Genere el ranking individual de cada carrera en PDF o Excel.
            </p>

        </div>

        <div class="header-buttons">

            <a
                href="<?= URL_BASE ?>resultados/listar.php"
                class="secondary-button"
            >
                ← Resultados
            </a>

            <a
                href="<?= URL_BASE ?>reportes.php"
                class="secondary-button"
            >
                Reportes generales
            </a>

        </div>

    </header>

    <section class="career-grid">

        <?php foreach ($carreras as $carrera): ?>

            <article class="career-card">

                <div class="career-card-header">

                    <div class="career-code">
                        <?= eReporteCarrera($carrera["codigo"]) ?>
                    </div>

                    <div>

                        <h2>
                            <?= eReporteCarrera($carrera["nombre"]) ?>
                        </h2>

                        <span>
                            Vacantes:
                            <?= (int) $carrera["vacantes"] ?>
                        </span>

                    </div>

                </div>

                <div class="career-stats">

                    <div>

                        <span>
                            Postulantes
                        </span>

                        <strong>
                            <?= (int) $carrera["total_postulantes"] ?>
                        </strong>

                    </div>

                    <div>

                        <span>
                            Evaluados
                        </span>

                        <strong>
                            <?= (int) $carrera["total_evaluados"] ?>
                        </strong>

                    </div>

                    <div>

                        <span>
                            Admitidos
                        </span>

                        <strong>
                            <?= (int) $carrera["total_admitidos"] ?>
                        </strong>

                    </div>

                </div>

                <div class="career-actions">

                    <a
                        href="<?= URL_BASE ?>reportes_carreras/pdf.php?id_carrera=<?= (int) $carrera["id_carrera"] ?>"
                        class="report-button pdf"
                        target="_blank"
                    >
                        PDF
                    </a>

                    <a
                        href="<?= URL_BASE ?>reportes_carreras/excel.php?id_carrera=<?= (int) $carrera["id_carrera"] ?>"
                        class="report-button excel"
                    >
                        Excel
                    </a>

                    <a
                        href="<?= URL_BASE ?>reportes_carreras/vista.php?id_carrera=<?= (int) $carrera["id_carrera"] ?>"
                        class="report-button view"
                    >
                        Ver Ranking
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

        <?php if (!$carreras): ?>

            <div class="empty-state">

                No existen carreras activas para generar reportes.

            </div>

        <?php endif; ?>

    </section>

</section>

<?php include __DIR__ . "/../includes/footer.php"; ?>
