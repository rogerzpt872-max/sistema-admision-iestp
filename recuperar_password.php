<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: recuperar_password.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/config/conexion.php';
$mensaje=''; $enlace='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $identificador=trim((string)($_POST['identificador']??''));
  $pdo=Conexion::obtener();
  $stmt=$pdo->prepare("SELECT id_usuario,correo,nombre_completo FROM usuarios WHERE (usuario=? OR correo=?) AND estado=1 LIMIT 1");
  $stmt->execute([$identificador,$identificador]); $u=$stmt->fetch();
  $mensaje='Si la cuenta existe, se generó una solicitud válida por 30 minutos.';
  if ($u) {
    $token=bin2hex(random_bytes(32)); $hash=hash('sha256',$token);
    $pdo->prepare("DELETE FROM recuperacion_password WHERE id_usuario=? OR vence_en<NOW() OR usado_en IS NOT NULL")->execute([$u['id_usuario']]);
    $pdo->prepare("INSERT INTO recuperacion_password(id_usuario,token_hash,vence_en,ip_solicitud) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE),?)")
      ->execute([$u['id_usuario'],$hash,$_SERVER['REMOTE_ADDR']??'']);
    $enlace=URL_BASE.'restablecer_password.php?token='.urlencode($token);
    if (!empty($u['correo'])) @mail((string)$u['correo'],'Recuperación de contraseña',"Abra este enlace: $enlace",'Content-Type: text/plain; charset=UTF-8');
  }
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Recuperar contraseña</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light"><main class="container py-5" style="max-width:560px"><div class="card shadow"><div class="card-body p-4"><h1 class="h3">Recuperar contraseña</h1><?php if($mensaje):?><div class="alert alert-info"><?=htmlspecialchars($mensaje)?></div><?php endif;?><?php if($enlace):?><div class="alert alert-warning"><strong>Modo local:</strong> <a href="<?=htmlspecialchars($enlace)?>">continuar con el restablecimiento</a>. En producción se envía por correo.</div><?php endif;?><form method="post"><label class="form-label">Usuario o correo</label><input class="form-control mb-3" name="identificador" required maxlength="150"><button class="btn btn-primary w-100">Generar enlace</button></form><a class="btn btn-link w-100 mt-2" href="<?=URL_BASE?>login.php">Volver al login</a></div></div></main></body></html>
