<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: caja/cierre.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

$tituloPagina = 'Cierre y arqueo de caja';
require_once __DIR__ . '/../includes/header.php';
exigirPermiso('caja.cerrar');
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/auditoria.php';
require_once __DIR__ . '/../config/csrf.php';

$pdo = Conexion::obtener();
$fecha = (string) ($_GET['fecha'] ?? $_POST['fecha'] ?? date('Y-m-d'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    $fecha = date('Y-m-d');
}

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(monto), 0) AS total, COUNT(*) AS operaciones
     FROM pagos
     WHERE DATE(fecha_pago) = ? AND estado = 'PAGADO'"
);
$stmt->execute([$fecha]);
$resumen = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'operaciones' => 0];
$totalSistema = (float) $resumen['total'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try { validarCsrf(); } catch (Throwable $e) { $_SESSION['error']=$e->getMessage(); header('Location: '.URL_BASE.'caja/cierre.php?fecha='.urlencode($fecha)); exit; }
    $montoContado = filter_input(INPUT_POST, 'monto_final', FILTER_VALIDATE_FLOAT);
    $observacion = trim((string) ($_POST['observacion'] ?? ''));

    if ($montoContado === false || $montoContado === null || $montoContado < 0) {
        $_SESSION['error'] = 'Ingrese un monto contado válido.';
        header('Location: ' . URL_BASE . 'caja/cierre.php?fecha=' . urlencode($fecha));
        exit;
    }

    $diferencia = (float) $montoContado - $totalSistema;
    $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);

    try {
        $pdo->beginTransaction();

        $buscar = $pdo->prepare('SELECT id_cierre FROM cierres_caja WHERE fecha = ? ORDER BY id_cierre DESC LIMIT 1');
        $buscar->execute([$fecha]);
        $idCierre = $buscar->fetchColumn();

        if ($idCierre) {
            $actualizar = $pdo->prepare(
                "UPDATE cierres_caja
                 SET hora_cierre = CURRENT_TIME,
                     ingresos = ?,
                     monto_final = ?,
                     diferencia = ?,
                     observacion = ?,
                     id_usuario = ?,
                     estado = 'CERRADO'
                 WHERE id_cierre = ?"
            );
            $actualizar->execute([
                $totalSistema,
                $montoContado,
                $diferencia,
                $observacion !== '' ? $observacion : null,
                $idUsuario > 0 ? $idUsuario : null,
                (int) $idCierre,
            ]);
        } else {
            $insertar = $pdo->prepare(
                "INSERT INTO cierres_caja
                    (fecha, hora_apertura, hora_cierre, monto_inicial, ingresos, egresos, monto_final, diferencia, observacion, id_usuario, estado)
                 VALUES
                    (?, '00:00:00', CURRENT_TIME, 0, ?, 0, ?, ?, ?, ?, 'CERRADO')"
            );
            $insertar->execute([
                $fecha,
                $totalSistema,
                $montoContado,
                $diferencia,
                $observacion !== '' ? $observacion : null,
                $idUsuario > 0 ? $idUsuario : null,
            ]);
        }

        registrarAuditoria(
            'CIERRE_CAJA',
            'Caja',
            "Cierre {$fecha}. Sistema: {$totalSistema}; contado: {$montoContado}; diferencia: {$diferencia}"
        );

        $pdo->commit();
        $_SESSION['mensaje'] = 'Cierre de caja registrado correctamente.';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Error al registrar cierre de caja: ' . $e->getMessage());
        $_SESSION['error'] = 'No se pudo registrar el cierre de caja.';
    }

    header('Location: ' . URL_BASE . 'caja/cierre.php?fecha=' . urlencode($fecha));
    exit;
}

$stmt = $pdo->prepare(
    "SELECT c.*, COALESCE(u.nombre_completo, 'Usuario no disponible') AS nombre_usuario
     FROM cierres_caja c
     LEFT JOIN usuarios u ON u.id_usuario = c.id_usuario
     WHERE c.fecha = ?
     ORDER BY c.id_cierre DESC
     LIMIT 1"
);
$stmt->execute([$fecha]);
$cierre = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">Cierre y arqueo de caja</h1>
    <a href="<?= URL_BASE ?>pagos/estado.php" class="btn btn-outline-secondary">Volver a pagos</a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="get" class="row g-2 mb-4">
                    <div class="col">
                        <input type="date" class="form-control" name="fecha" value="<?= htmlspecialchars($fecha) ?>">
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary">Consultar</button>
                    </div>
                </form>

                <div class="alert alert-info">
                    <strong><?= (int) $resumen['operaciones'] ?></strong> operaciones ·
                    Total del sistema: <strong>S/ <?= number_format($totalSistema, 2) ?></strong>
                </div>

                <form method="post"><?= csrfCampo() ?>
                    <input type="hidden" name="fecha" value="<?= htmlspecialchars($fecha) ?>">

                    <label class="form-label">Monto contado al cierre</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        class="form-control mb-3"
                        name="monto_final"
                        value="<?= htmlspecialchars((string) ($cierre['monto_final'] ?? $totalSistema)) ?>"
                        required
                    >

                    <label class="form-label">Observación</label>
                    <textarea class="form-control mb-3" name="observacion" maxlength="500"><?= htmlspecialchars((string) ($cierre['observacion'] ?? '')) ?></textarea>

                    <button class="btn btn-success w-100">Registrar cierre</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Resultado del cierre</div>
            <div class="card-body">
                <?php if ($cierre): ?>
                    <dl class="row">
                        <dt class="col-sm-5">Fecha</dt>
                        <dd class="col-sm-7"><?= htmlspecialchars((string) $cierre['fecha']) ?></dd>

                        <dt class="col-sm-5">Responsable</dt>
                        <dd class="col-sm-7"><?= htmlspecialchars((string) $cierre['nombre_usuario']) ?></dd>

                        <dt class="col-sm-5">Ingresos del sistema</dt>
                        <dd class="col-sm-7">S/ <?= number_format((float) $cierre['ingresos'], 2) ?></dd>

                        <dt class="col-sm-5">Monto contado</dt>
                        <dd class="col-sm-7">S/ <?= number_format((float) $cierre['monto_final'], 2) ?></dd>

                        <dt class="col-sm-5">Diferencia</dt>
                        <dd class="col-sm-7 fw-bold <?= abs((float) $cierre['diferencia']) < 0.01 ? 'text-success' : 'text-danger' ?>">
                            S/ <?= number_format((float) $cierre['diferencia'], 2) ?>
                        </dd>

                        <dt class="col-sm-5">Estado</dt>
                        <dd class="col-sm-7"><?= htmlspecialchars((string) $cierre['estado']) ?></dd>
                    </dl>

                    <button onclick="window.print()" class="btn btn-outline-primary">Imprimir arqueo</button>
                <?php else: ?>
                    <p class="text-muted">Todavía no se registró un cierre para esta fecha.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
