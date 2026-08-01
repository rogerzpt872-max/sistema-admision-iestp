<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: restablecer_password.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
require_once __DIR__.'/config/config.php'; require_once __DIR__.'/config/conexion.php';
$token=(string)($_GET['token']??$_POST['token']??''); $error=''; $ok=''; $pdo=Conexion::obtener();
$stmt=$pdo->prepare("SELECT r.id_recuperacion,r.id_usuario FROM recuperacion_password r WHERE r.token_hash=? AND r.usado_en IS NULL AND r.vence_en>NOW() LIMIT 1");
$stmt->execute([hash('sha256',$token)]); $sol=$stmt->fetch();
if(!$sol)$error='El enlace es inválido o ya venció.';
if($_SERVER['REQUEST_METHOD']==='POST' && $sol){$p=(string)($_POST['password']??'');$c=(string)($_POST['confirmar']??'');if(strlen($p)<8)$error='La contraseña debe tener al menos 8 caracteres.';elseif($p!==$c)$error='Las contraseñas no coinciden.';else{$pdo->beginTransaction();$pdo->prepare("UPDATE usuarios SET password=?,intentos_fallidos=0,bloqueado_hasta=NULL WHERE id_usuario=?")->execute([password_hash($p,PASSWORD_DEFAULT),$sol['id_usuario']]);$pdo->prepare("UPDATE recuperacion_password SET usado_en=NOW() WHERE id_recuperacion=?")->execute([$sol['id_recuperacion']]);$pdo->commit();$ok='Contraseña actualizada correctamente.';}}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Restablecer contraseña</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light"><main class="container py-5" style="max-width:560px"><div class="card shadow"><div class="card-body p-4"><h1 class="h3">Nueva contraseña</h1><?php if($error):?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif;?><?php if($ok):?><div class="alert alert-success"><?=htmlspecialchars($ok)?></div><a class="btn btn-primary w-100" href="<?=URL_BASE?>login.php">Iniciar sesión</a><?php elseif($sol):?><form method="post"><input type="hidden" name="token" value="<?=htmlspecialchars($token)?>"><label class="form-label">Contraseña nueva</label><input type="password" class="form-control mb-3" name="password" minlength="8" required><label class="form-label">Confirmar contraseña</label><input type="password" class="form-control mb-3" name="confirmar" minlength="8" required><button class="btn btn-primary w-100">Guardar contraseña</button></form><?php endif;?></div></div></main></body></html>
