<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: cambiar_password.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once("config/auth.php");
require_once("config/conexion.php");

$pdo = Conexion::obtener();

if(isset($_POST["guardar"])){

    $actual = $_POST["actual"];
    $nueva = $_POST["nueva"];
    $repetir = $_POST["repetir"];

    if(empty($actual) || empty($nueva) || empty($repetir)){

        echo "<script>
        alert('Complete todos los campos');
        window.location='cambiar_password.php';
        </script>";
        exit();

    }

    if($nueva != $repetir){

        echo "<script>
        alert('Las contraseñas nuevas no coinciden');
        window.location='cambiar_password.php';
        </script>";
        exit();

    }

    $sql = $pdo->prepare("SELECT * FROM usuarios WHERE id=?");
    $sql->execute([$_SESSION["id"]]);

    $usuario = $sql->fetch(PDO::FETCH_ASSOC);

    if(!password_verify($actual,$usuario["password"])){

        echo "<script>
        alert('La contraseña actual es incorrecta');
        window.location='cambiar_password.php';
        </script>";
        exit();

    }

    $password = password_hash($nueva,PASSWORD_DEFAULT);

    $sql = $pdo->prepare("UPDATE usuarios SET password=? WHERE id=?");

    $sql->execute([$password,$_SESSION["id"]]);

    echo "<script>
    alert('Contraseña actualizada correctamente');
    window.location='index.php';
    </script>";

}

include("includes/header.php");

?>

<div class="container mt-4">

<div class="card shadow">

<div class="card-header bg-primary text-white">

<h3>Cambiar Contraseña</h3>

</div>

<div class="card-body">

<form method="POST">

<div class="mb-3">

<label>Contraseña Actual</label>

<input
type="password"
name="actual"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Nueva Contraseña</label>

<input
type="password"
name="nueva"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Repetir Nueva Contraseña</label>

<input
type="password"
name="repetir"
class="form-control"
required>

</div>

<button
name="guardar"
class="btn btn-success">

Guardar Cambios

</button>

<a
href="index.php"
class="btn btn-secondary">

Cancelar

</a>

</form>

</div>

</div>

</div>

<?php include("includes/footer.php"); ?>