<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: api/api_dashboard.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

require_once __DIR__.'/../config/auth.php';require_once __DIR__.'/../config/conexion.php';verificarSesion();header('Content-Type: application/json; charset=utf-8');$pdo=Conexion::obtener();echo json_encode(['postulantes'=>(int)$pdo->query('SELECT COUNT(*) FROM postulantes')->fetchColumn(),'carreras'=>(int)$pdo->query('SELECT COUNT(*) FROM carreras WHERE estado=1')->fetchColumn(),'resultados'=>(int)$pdo->query('SELECT COUNT(*) FROM examenes')->fetchColumn()],JSON_UNESCAPED_UNICODE);