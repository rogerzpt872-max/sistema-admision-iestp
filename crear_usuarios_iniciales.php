<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: crear_usuarios_iniciales.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__ . "/config/conexion.php";
$pdo = Conexion::obtener();
$usuarios = [
    ["Administrador General", "admin", "admin123", "Administrador", "admin@iestphuancane.edu.pe"],
    ["Docente de Admisión 1", "docente1", "123456", "Docente", "docente1@iestphuancane.edu.pe"],
    ["Docente de Admisión 2", "docente2", "123456", "Docente", "docente2@iestphuancane.edu.pe"],
    ["Usuario de Consulta", "usuario", "123456", "Usuario", "usuario@iestphuancane.edu.pe"]
];
$buscarRol = $pdo->prepare("SELECT id_rol FROM roles WHERE nombre=? AND estado=1 LIMIT 1");
$buscarUsuario = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE usuario=? LIMIT 1");
$insertar = $pdo->prepare("INSERT INTO usuarios(id_rol,nombre_completo,usuario,password,correo,estado) VALUES(?,?,?,?,?,1)");
$actualizar = $pdo->prepare("UPDATE usuarios SET id_rol=?,nombre_completo=?,password=?,correo=?,estado=1 WHERE id_usuario=?");
foreach ($usuarios as [$nombre,$login,$clave,$rol,$correo]) {
    $buscarRol->execute([$rol]);
    $idRol=(int)$buscarRol->fetchColumn();
    if(!$idRol){continue;}
    $hash=password_hash($clave,PASSWORD_DEFAULT);
    $buscarUsuario->execute([$login]);
    $id=(int)$buscarUsuario->fetchColumn();
    if($id){$actualizar->execute([$idRol,$nombre,$hash,$correo,$id]);}
    else{$insertar->execute([$idRol,$nombre,$login,$hash,$correo]);}
}
echo '<h2>Usuarios iniciales creados o actualizados.</h2><p>Elimine este archivo después de usarlo.</p>';
