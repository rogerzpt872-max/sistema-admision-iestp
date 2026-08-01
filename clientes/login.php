<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: clientes/login.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once "../config/config.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Portal del Postulante</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body class="bg-light">

<div class="container mt-5">

<div class="card shadow">

<div class="card-header bg-primary text-white">

<h3>Portal del Postulante</h3>

</div>

<div class="card-body">

<p>El Portal del Postulante está funcionando correctamente.</p>

<a href="<?= URL_BASE ?>" class="btn btn-primary">

Volver al Sistema

</a>

</div>

</div>

</div>

</body>
</html>