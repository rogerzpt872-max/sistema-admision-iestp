<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: dashboard/datos.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/permisos.php';

verificarSesion();

if (!tienePermiso('dashboard.ver') && !esAdministrador()) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Acceso denegado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = Conexion::obtener();

function dashboardTablaExiste(PDO $pdo, string $tabla): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$tabla]);
    return (int) $stmt->fetchColumn() > 0;
}

try {
    $resumen = [
        'postulantes' => (int) $pdo->query('SELECT COUNT(*) FROM postulantes WHERE estado = 1')->fetchColumn(),
        'hoy' => (int) $pdo->query('SELECT COUNT(*) FROM postulantes WHERE estado = 1 AND DATE(fecha_registro) = CURDATE()')->fetchColumn(),
        'admitidos' => (int) $pdo->query("SELECT COUNT(*) FROM postulantes WHERE estado = 1 AND estado_postulacion = 'ADMITIDO'")->fetchColumn(),
        'evaluados' => (int) $pdo->query('SELECT COUNT(DISTINCT id_postulante) FROM examenes')->fetchColumn(),
    ];

    $carreras = $pdo->query(
        "SELECT c.codigo, c.nombre, c.vacantes, COUNT(p.id_postulante) AS postulantes,
                SUM(CASE WHEN p.estado_postulacion = 'ADMITIDO' THEN 1 ELSE 0 END) AS admitidos
         FROM carreras c
         LEFT JOIN postulantes p ON p.id_carrera = c.id_carrera AND p.estado = 1
         WHERE c.estado = 1
         GROUP BY c.id_carrera, c.codigo, c.nombre, c.vacantes
         ORDER BY postulantes DESC, c.nombre"
    )->fetchAll(PDO::FETCH_ASSOC);

    $resultados = $pdo->query(
        "SELECT estado_postulacion AS estado, COUNT(*) AS total
         FROM postulantes
         WHERE estado = 1
         GROUP BY estado_postulacion"
    )->fetchAll(PDO::FETCH_ASSOC);

    $generos = $pdo->query(
        "SELECT sexo, COUNT(*) AS total FROM postulantes WHERE estado = 1 GROUP BY sexo"
    )->fetchAll(PDO::FETCH_ASSOC);

    $pagosMes = [];
    $resumen['recaudado_hoy'] = 0.0;
    $resumen['recaudado_mes'] = 0.0;

    if (dashboardTablaExiste($pdo, 'pagos')) {
        $resumen['recaudado_hoy'] = (float) $pdo->query(
            "SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE estado = 'PAGADO' AND DATE(fecha_pago) = CURDATE()"
        )->fetchColumn();
        $resumen['recaudado_mes'] = (float) $pdo->query(
            "SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE estado = 'PAGADO' AND YEAR(fecha_pago)=YEAR(CURDATE()) AND MONTH(fecha_pago)=MONTH(CURDATE())"
        )->fetchColumn();
        $pagosMes = $pdo->query(
            "SELECT DATE_FORMAT(fecha_pago, '%Y-%m') AS periodo, ROUND(SUM(monto),2) AS total
             FROM pagos
             WHERE estado = 'PAGADO' AND fecha_pago >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
             GROUP BY DATE_FORMAT(fecha_pago, '%Y-%m')
             ORDER BY periodo"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'ok' => true,
        'actualizado' => date('d/m/Y H:i:s'),
        'resumen' => $resumen,
        'carreras' => $carreras,
        'resultados' => $resultados,
        'generos' => $generos,
        'pagos_mes' => $pagosMes,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Dashboard datos: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudieron cargar las estadísticas.'], JSON_UNESCAPED_UNICODE);
}
