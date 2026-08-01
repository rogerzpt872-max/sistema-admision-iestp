<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: ia/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/conexion.php';

verificarSesion();

$pdo = Conexion::obtener();
$tituloPagina = 'Asistente IA';

function iaEscapar(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function iaContiene(string $texto, array $palabras): bool
{
    foreach ($palabras as $palabra) {
        if (str_contains($texto, $palabra)) {
            return true;
        }
    }
    return false;
}

function iaResponder(PDO $pdo, string $pregunta): string
{
    $texto = function_exists('mb_strtolower')
        ? mb_strtolower(trim($pregunta), 'UTF-8')
        : strtolower(trim($pregunta));

    if ($texto === '') {
        return 'Escribe una consulta para poder ayudarte.';
    }

    try {
        if (iaContiene($texto, ['cuantos postulantes', 'total de postulantes', 'postulantes registrados'])) {
            $total = (int) $pdo->query('SELECT COUNT(*) FROM postulantes')->fetchColumn();
            return "Actualmente existen {$total} postulantes registrados en el sistema.";
        }

        if (iaContiene($texto, ['cuanto se recaudo', 'total recaudado', 'recaudación', 'recaudacion'])) {
            $total = (float) $pdo->query("SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE estado = 'PAGADO'")->fetchColumn();
            return 'El total recaudado por pagos confirmados es S/ ' . number_format($total, 2) . '.';
        }

        if (iaContiene($texto, ['pagaron', 'pagos confirmados'])) {
            $total = (int) $pdo->query("SELECT COUNT(DISTINCT id_postulante) FROM pagos WHERE estado = 'PAGADO'")->fetchColumn();
            return "Hay {$total} postulantes con pago confirmado. Puedes revisar el detalle en Estado de Pagos.";
        }

        if (iaContiene($texto, ['admitidos', 'ingresantes'])) {
            $total = (int) $pdo->query("SELECT COUNT(*) FROM postulantes WHERE estado_postulacion = 'ADMITIDO'")->fetchColumn();
            return "Actualmente hay {$total} postulantes con estado ADMITIDO.";
        }

        if (iaContiene($texto, ['registrar postulante', 'nuevo postulante'])) {
            return 'Ingresa a Admisión → Registrar postulante. Completa el DNI, datos personales, carrera y fotografía; después pulsa Guardar.';
        }

        if (iaContiene($texto, ['registrar pago', 'nuevo pago'])) {
            return 'Ingresa a Pagos → Registrar pago. Busca al postulante por DNI, indica monto, método y número de operación, y confirma el registro.';
        }

        if (iaContiene($texto, ['estado de pagos', 'ver pagos', 'consultar pagos'])) {
            return 'Abre Pagos → Estado de Pagos. Allí puedes filtrar por pagados o pendientes, editar, anular y emitir comprobantes.';
        }

        if (iaContiene($texto, ['cierre de caja', 'cerrar caja', 'arqueo'])) {
            return 'Ingresa a Caja → Cierre y arqueo. Verifica ingresos, egresos, monto final y diferencia antes de confirmar el cierre.';
        }

        if (iaContiene($texto, ['carnet', 'carné'])) {
            return 'Ingresa a Admisión → Carnets y constancias. Selecciona al postulante y utiliza Ver o Imprimir carnet.';
        }

        if (iaContiene($texto, ['reporte', 'excel', 'pdf'])) {
            return 'Abre Reportes. Según tu permiso podrás generar reportes generales o avanzados y exportarlos en PDF o Excel.';
        }

        if (iaContiene($texto, ['contraseña', 'password'])) {
            return 'Abre el menú de usuario en la parte superior y selecciona Cambiar contraseña. Usa una clave segura y no la compartas.';
        }
    } catch (Throwable $error) {
        error_log('Asistente IA: ' . $error->getMessage());
        return 'No pude consultar la base de datos en este momento. Revisa la conexión y vuelve a intentarlo.';
    }

    return 'Puedo ayudarte con postulantes, pagos, caja, carnets, resultados, reportes, usuarios y configuración. Prueba preguntando: “¿Cuántos postulantes hay?” o “¿Cómo registro un pago?”.';
}

$pregunta = trim((string) ($_POST['pregunta'] ?? ''));
$respuesta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $tokenSesion = (string) ($_SESSION['csrf_ia'] ?? '');

    if ($tokenSesion === '' || !hash_equals($tokenSesion, $token)) {
        $respuesta = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
    } else {
        $respuesta = iaResponder($pdo, $pregunta);
    }
}

if (empty($_SESSION['csrf_ia'])) {
    $_SESSION['csrf_ia'] = bin2hex(random_bytes(24));
}

require __DIR__ . '/../includes/header.php';
?>

<div class="container-xl">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <span class="badge text-bg-primary mb-2"><i class="fa-solid fa-robot me-1"></i>Asistente funcional</span>
            <h1 class="h2 fw-bold mb-1">IA Asistente del Sistema</h1>
            <p class="text-secondary mb-0">Consulta datos básicos y recibe orientación sobre los módulos.</p>
        </div>
        <a class="btn btn-outline-primary" href="<?= URL_BASE ?>ia/index.php"><i class="fa-solid fa-rotate-right me-2"></i>Nueva consulta</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="rounded-4 bg-primary text-white d-grid align-items-center justify-content-center" style="width:62px;height:62px;font-size:1.55rem"><i class="fa-solid fa-robot"></i></div>
                        <div><h2 class="h5 mb-1">¿En qué puedo ayudarte?</h2><p class="text-secondary mb-0">Escribe una pregunta relacionada con el sistema de admisión.</p></div>
                    </div>

                    <?php if ($respuesta !== ''): ?>
                        <div class="alert alert-primary border-0 rounded-4 p-4" role="status">
                            <div class="d-flex gap-3"><i class="fa-solid fa-wand-magic-sparkles fs-4 mt-1"></i><div><strong class="d-block mb-2">Respuesta</strong><span><?= iaEscapar($respuesta) ?></span></div></div>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= URL_BASE ?>ia/index.php" class="mt-4">
                        <input type="hidden" name="csrf_token" value="<?= iaEscapar($_SESSION['csrf_ia']) ?>">
                        <label for="pregunta" class="form-label fw-semibold">Tu consulta</label>
                        <textarea class="form-control form-control-lg" name="pregunta" id="pregunta" rows="4" maxlength="500" required placeholder="Ejemplo: ¿Cuántos postulantes están registrados?"><?= iaEscapar($pregunta) ?></textarea>
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mt-3">
                            <small class="text-secondary">No escribas contraseñas ni información sensible.</small>
                            <button class="btn btn-primary btn-lg px-4" type="submit"><i class="fa-solid fa-paper-plane me-2"></i>Consultar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Preguntas rápidas</h2>
                    <div class="d-grid gap-2" id="preguntasRapidas">
                        <?php foreach ([
                            '¿Cuántos postulantes hay?',
                            '¿Cuánto se recaudó?',
                            '¿Cómo registro un pago?',
                            '¿Cómo cierro la caja?',
                            '¿Cómo genero un carnet?',
                            '¿Cómo exporto un reporte?'
                        ] as $sugerencia): ?>
                            <button type="button" class="btn btn-light border text-start pregunta-rapida"><?= iaEscapar($sugerencia) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <hr class="my-4">
                    <h3 class="h6">Accesos directos</h3>
                    <div class="list-group list-group-flush">
                        <a class="list-group-item list-group-item-action px-0" href="<?= URL_BASE ?>pagos/estado.php"><i class="fa-solid fa-credit-card text-primary me-2"></i>Módulo de Pagos</a>
                        <a class="list-group-item list-group-item-action px-0" href="<?= URL_BASE ?>postulantes/listar.php"><i class="fa-solid fa-users text-primary me-2"></i>Postulantes</a>
                        <a class="list-group-item list-group-item-action px-0" href="<?= URL_BASE ?>reportes.php"><i class="fa-solid fa-chart-column text-primary me-2"></i>Reportes</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.pregunta-rapida').forEach((boton) => {
    boton.addEventListener('click', () => {
        const campo = document.getElementById('pregunta');
        campo.value = boton.textContent.trim();
        campo.focus();
    });
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
