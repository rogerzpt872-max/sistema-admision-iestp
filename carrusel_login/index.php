<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carrusel_login/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

$pdo = Conexion::obtener();

try {

    $slides = $pdo->query(
        "SELECT
            cl.*,
            c.codigo,
            c.nombre AS carrera
         FROM carrusel_login cl
         INNER JOIN carreras c
            ON c.id_carrera = cl.id_carrera
         ORDER BY
            cl.orden ASC,
            c.codigo ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $error) {

    error_log(
        "Carrusel login: "
        .
        $error->getMessage()
    );

    $slides = [];
}

require __DIR__ . "/../includes/header.php";

?>

<link
    rel="stylesheet"
    href="<?= URL_BASE ?>assets/css/carrusel-login-admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/carrusel-login-admin.css') ?>"
>

<section class="carousel-admin-page">

    <header class="carousel-admin-header">

        <div>

            <h1>
                Carrusel de Carreras
            </h1>

            <p>
                Administre las imágenes que aparecen en el login.
            </p>

        </div>

        <div class="header-actions">

            <a
                href="<?= URL_BASE ?>configuracion/index.php"
                class="button secondary"
            >
                ← Configuración
            </a>

            <a
                href="<?= URL_BASE ?>carrusel_login/crear.php"
                class="button primary"
            >
                + Agregar carrera
            </a>

        </div>

    </header>

    <?php if (!empty($_SESSION["mensaje"])): ?>

        <div class="alert success">
            <?= htmlspecialchars($_SESSION["mensaje"]) ?>
        </div>

        <?php unset($_SESSION["mensaje"]); ?>

    <?php endif; ?>

    <?php if (!empty($_SESSION["error"])): ?>

        <div class="alert error">
            <?= htmlspecialchars($_SESSION["error"]) ?>
        </div>

        <?php unset($_SESSION["error"]); ?>

    <?php endif; ?>

    <div class="carousel-list">

        <?php foreach ($slides as $slide): ?>

            <article class="carousel-card">

                <img
                    src="<?= URL_BASE ?><?= htmlspecialchars($slide["imagen"]) ?>"
                    alt="<?= htmlspecialchars($slide["carrera"]) ?>"
                >

                <div class="carousel-card-body">

                    <div class="card-heading">

                        <span>
                            <?= htmlspecialchars($slide["codigo"]) ?>
                        </span>

                        <strong>
                            <?= htmlspecialchars($slide["carrera"]) ?>
                        </strong>

                    </div>

                    <h2>
                        <?= htmlspecialchars(
                            $slide["titulo"]
                            ?: $slide["carrera"]
                        ) ?>
                    </h2>

                    <p>
                        <?= htmlspecialchars(
                            $slide["descripcion"]
                            ?: "Sin descripción."
                        ) ?>
                    </p>

                    <div class="card-meta">

                        <span>
                            Orden:
                            <?= (int) $slide["orden"] ?>
                        </span>

                        <span class="<?= (int) $slide["activo"] === 1 ? "active" : "inactive" ?>">
                            <?= (int) $slide["activo"] === 1 ? "ACTIVO" : "OCULTO" ?>
                        </span>

                    </div>

                    <div class="card-actions">

                        <a
                            href="<?= URL_BASE ?>carrusel_login/editar.php?id=<?= (int) $slide["id_carrusel"] ?>"
                            class="action edit"
                        >
                            Editar
                        </a>

                        <form
                            action="<?= URL_BASE ?>carrusel_login/cambiar_estado.php"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="id_carrusel"
                                value="<?= (int) $slide["id_carrusel"] ?>"
                            >

                            <button
                                type="submit"
                                class="action status"
                            >
                                <?= (int) $slide["activo"] === 1
                                    ? "Ocultar"
                                    : "Activar"
                                ?>
                            </button>

                        </form>

                        <form
                            action="<?= URL_BASE ?>carrusel_login/eliminar.php"
                            method="POST"
                            onsubmit="return confirm('¿Eliminar esta imagen del carrusel?');"
                        >

                            <input
                                type="hidden"
                                name="id_carrusel"
                                value="<?= (int) $slide["id_carrusel"] ?>"
                            >

                            <button
                                type="submit"
                                class="action delete"
                            >
                                Eliminar
                            </button>

                        </form>

                    </div>

                </div>

            </article>

        <?php endforeach; ?>

        <?php if (!$slides): ?>

            <div class="empty-state">

                <h2>
                    No existen imágenes en el carrusel
                </h2>

                <p>
                    Agregue una fotografía para cada carrera.
                </p>

            </div>

        <?php endif; ?>

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
