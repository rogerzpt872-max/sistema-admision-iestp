<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: crear_usuario_admin.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__ . "/config/conexion.php";
$pdo=Conexion::obtener();
$idRol=$pdo->query("SELECT id_rol FROM roles WHERE nombre='Administrador' LIMIT 1")->fetchColumn();
if(!$idRol){die('No existe el rol Administrador. Importe primero el SQL del proyecto.');}
$existe=$pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario='admin'");$existe->execute();
if($existe->fetchColumn()>0){die('El usuario admin ya existe.');}
$pdo->prepare("INSERT INTO usuarios(id_rol,nombre_completo,usuario,password,correo,estado) VALUES(?,?,?,?,?,1)")->execute([$idRol,'Administrador General','admin',password_hash('admin123',PASSWORD_DEFAULT),'admin@iestphuancane.edu.pe']);
echo 'Administrador creado. Usuario: admin / Contraseña: admin123. Elimine este archivo después de usarlo.';
