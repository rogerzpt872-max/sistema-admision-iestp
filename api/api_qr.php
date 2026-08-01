<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: api/api_qr.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexion.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'ID de postulante inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = Conexion::obtener();
$stmt = $pdo->prepare('SELECT codigo_postulante FROM postulantes WHERE id_postulante = ? AND estado = 1 LIMIT 1');
$stmt->execute([$id]);
$codigo = $stmt->fetchColumn();

if (!$codigo) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'mensaje' => 'El postulante no existe o está inactivo.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$url = URL_PUBLICA_QR . 'verificar.php?codigo=' . rawurlencode((string) $codigo);
echo json_encode(['ok' => true, 'codigo' => $codigo, 'url' => $url], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
