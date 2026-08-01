<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: api/notificaciones.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);require_once __DIR__.'/../config/auth.php';require_once __DIR__.'/../config/conexion.php';header('Content-Type: application/json; charset=UTF-8');if(!sesionIniciada()){http_response_code(401);echo json_encode(['ok'=>false]);exit;}$pdo=Conexion::obtener();$st=$pdo->prepare("SELECT id_notificacion,titulo,mensaje,url,fecha FROM notificaciones WHERE leida=0 AND (id_usuario=? OR (id_usuario IS NULL AND id_rol=?)) ORDER BY fecha DESC LIMIT 10");$st->execute([$_SESSION['id_usuario'],$_SESSION['id_rol']]);echo json_encode(['ok'=>true,'items'=>$st->fetchAll()],JSON_UNESCAPED_UNICODE);
