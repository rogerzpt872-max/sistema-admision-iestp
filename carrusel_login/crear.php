<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: carrusel_login/crear.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

soloAdministrador();

$pdo = Conexion::obtener();

$carreras = $pdo->query(
    "SELECT
        c.id_carrera,
        c.codigo,
        c.nombre
     FROM carreras c
     LEFT JOIN carrusel_login cl
        ON cl.id_carrera = c.id_carrera
     WHERE c.estado = 1
       AND cl.id_carrusel IS NULL
     ORDER BY c.codigo"
)->fetchAll(PDO::FETCH_ASSOC);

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
                Agregar imagen de carrera
            </h1>

            <p>
                Seleccione la carrera y cargue una fotografía.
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
        action="<?= URL_BASE ?>carrusel_login/guardar.php"
        method="POST"
        enctype="multipart/form-data"
        class="carousel-form"
    >

        <div class="field">

            <label for="id_carrera">
                Carrera *
            </label>

            <select
                name="id_carrera"
                id="id_carrera"
                required
            >

                <option value="">
                    Seleccione
                </option>

                <?php foreach ($carreras as $carrera): ?>

                    <option value="<?= (int) $carrera["id_carrera"] ?>">
                        <?= htmlspecialchars(
                            $carrera["codigo"]
                            .
                            " - "
                            .
                            $carrera["nombre"]
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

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
                value="1"
                required
            >

        </div>

        <div class="field full">

            <label for="titulo">
                Título mostrado
            </label>

            <input
                type="text"
                name="titulo"
                id="titulo"
                maxlength="180"
                placeholder="Opcional: se usará el nombre de la carrera"
            >

        </div>

        <div class="field full">

            <label for="descripcion">
                Descripción breve
            </label>

            <textarea
                name="descripcion"
                id="descripcion"
                rows="4"
                maxlength="500"
            ></textarea>

        </div>

        <div class="field full">

            <label for="imagen">
                Imagen de la carrera *
            </label>

            <input
                type="file"
                name="imagen"
                id="imagen"
                accept=".jpg,.jpeg,.png,.webp"
                required
            >

            <small>
                Recomendado: 1600 × 900 px. Máximo 3 MB.
            </small>

        </div>

        <label class="check-option full">

            <input
                type="checkbox"
                name="activo"
                value="1"
                checked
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
                Guardar
            </button>

        </div>

    </form>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
