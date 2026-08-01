<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: config/acceso_denegado.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once("config/auth.php");

include("includes/header.php");

?>

<div class="card shadow">

    <div class="card-body text-center py-5">

        <i
            class="fa-solid fa-lock text-danger"
            style="font-size:70px">
        </i>

        <h2 class="mt-4 text-danger">
            Acceso denegado
        </h2>

        <p>
            Su cuenta no tiene permiso para acceder a este módulo.
        </p>

        <a
            href="index.php"
            class="btn btn-primary">

            Volver al inicio

        </a>

    </div>

</div>

<?php include("includes/footer.php"); ?>