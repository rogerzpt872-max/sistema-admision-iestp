<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carrusel_login/editar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

$pdo = Conexion::obtener();

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

$stmt = $pdo->prepare(
    "SELECT
        cl.*,
        c.codigo,
        c.nombre AS carrera
     FROM carrusel_login cl
     INNER JOIN carreras c
        ON c.id_carrera = cl.id_carrera
     WHERE cl.id_carrusel = ?
     LIMIT 1"
);

$stmt->execute([$id]);

$slide = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$slide) {
    $_SESSION["error"] = "El registro no existe.";
    header("Location: " . URL_BASE . "carrusel_login/index.php");
    exit();
}

require __DIR__ . "/../includes/header.php";

?>

<link
    rel="stylesheet"
    href="<?= URL_BASE ?>assets/css/carrusel-login-admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/carrusel-login-admin.css') ?>"
>

<section class="carousel-form-page">

    <header class="carousel-admin-header">

        <div>

            <h1>
                Editar imagen
            </h1>

            <p>
                <?= htmlspecialchars(
                    $slide["codigo"]
                    .
                    " - "
                    .
                    $slide["carrera"]
                ) ?>
            </p>

        </div>

        <a
            href="<?= URL_BASE ?>carrusel_login/index.php"
            class="button secondary"
        >
            ← Volver
        </a>

    </header>

    <form
        action="<?= URL_BASE ?>carrusel_login/actualizar.php"
        method="POST"
        enctype="multipart/form-data"
        class="carousel-form"
    >

        <input
            type="hidden"
            name="id_carrusel"
            value="<?= (int) $slide["id_carrusel"] ?>"
        >

        <div class="current-image full">

            <img
                src="<?= URL_BASE ?><?= htmlspecialchars($slide["imagen"]) ?>"
                alt="Imagen actual"
            >

        </div>

        <div class="field">

            <label for="orden">
                Orden
            </label>

            <input
                type="number"
                name="orden"
                id="orden"
                min="1"
                value="<?= (int) $slide["orden"] ?>"
                required
            >

        </div>

        <div class="field">

            <label for="imagen">
                Cambiar imagen
            </label>

            <input
                type="file"
                name="imagen"
                id="imagen"
                accept=".jpg,.jpeg,.png,.webp"
            >

        </div>

        <div class="field full">

            <label for="titulo">
                Título
            </label>

            <input
                type="text"
                name="titulo"
                id="titulo"
                maxlength="180"
                value="<?= htmlspecialchars($slide["titulo"] ?? "") ?>"
            >

        </div>

        <div class="field full">

            <label for="descripcion">
                Descripción
            </label>

            <textarea
                name="descripcion"
                id="descripcion"
                rows="4"
                maxlength="500"
            ><?= htmlspecialchars($slide["descripcion"] ?? "") ?></textarea>

        </div>

        <label class="check-option full">

            <input
                type="checkbox"
                name="activo"
                value="1"
                <?= (int) $slide["activo"] === 1 ? "checked" : "" ?>
            >

            Mostrar en el login
        </label>

        <div class="form-actions full">

            <a
                href="<?= URL_BASE ?>carrusel_login/index.php"
                class="button secondary"
            >
                Cancelar
            </a>

            <button
                type="submit"
                class="button primary"
            >
                Guardar cambios
            </button>

        </div>

    </form>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
