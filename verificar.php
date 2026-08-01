<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: verificar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/conexion.php';

function ePublico(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function rutaPublicaArchivo(string $ruta, string $alternativa): string
{
    $ruta = ltrim(str_replace('\\', '/', trim($ruta)), '/');
    if ($ruta === '' || str_contains($ruta, '../')) {
        return $alternativa;
    }

    $base = realpath(__DIR__);
    $archivo = realpath(__DIR__ . '/' . $ruta);
    if ($base === false || $archivo === false || !is_file($archivo) || !str_starts_with($archivo, $base . DIRECTORY_SEPARATOR)) {
        return $alternativa;
    }

    return URL_BASE . implode('/', array_map('rawurlencode', explode('/', $ruta)));
}

$pdo = Conexion::obtener();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$codigo = strtoupper(trim((string) ($_GET['codigo'] ?? '')));
$postulante = null;
$error = '';

if ((!$id || $id <= 0) && $codigo === '') {
    http_response_code(400);
    $error = 'El enlace de verificación no contiene un código válido.';
} elseif ($codigo !== '' && !preg_match('/^[A-Z0-9\-]{4,30}$/', $codigo)) {
    http_response_code(400);
    $error = 'El formato del código de postulante no es válido.';
} else {
    $sql = "SELECT
                p.id_postulante,
                p.codigo_postulante,
                p.dni,
                p.apellido_paterno,
                p.apellido_materno,
                p.nombres,
                p.foto,
                p.estado,
                p.estado_postulacion,
                p.fecha_registro,
                c.codigo AS codigo_carrera,
                c.nombre AS carrera,
                e.puntaje,
                e.resultado,
                e.fecha_examen
            FROM postulantes p
            INNER JOIN carreras c ON c.id_carrera = p.id_carrera
            LEFT JOIN examenes e ON e.id_postulante = p.id_postulante
            WHERE " . ($codigo !== '' ? 'p.codigo_postulante = ?' : 'p.id_postulante = ?') . "
            ORDER BY e.id_examen DESC
            LIMIT 1";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$codigo !== '' ? $codigo : $id]);
        $postulante = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $ex) {
        error_log('Error en verificación pública: ' . $ex->getMessage());
        http_response_code(500);
        $error = 'No fue posible verificar el carnet en este momento.';
    }

    if ($postulante === null && $error === '') {
        http_response_code(404);
        $error = 'No existe un carnet asociado al código proporcionado.';
    }
}

try {
    $configuracion = $pdo->query("SELECT nombre_institucion, direccion, telefono, correo, logo, periodo_admision FROM configuracion ORDER BY id_configuracion ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $ex) {
    $configuracion = [];
}

$logo = rutaPublicaArchivo((string) ($configuracion['logo'] ?? ''), URL_BASE . 'img/logo.jpg');
$foto = URL_BASE . 'assets/img/sin_foto.png';
if ($postulante !== null && !empty($postulante['foto'])) {
    $foto = rutaPublicaArchivo('fotos/' . basename((string) $postulante['foto']), $foto);
}

$nombreCompleto = $postulante
    ? trim($postulante['apellido_paterno'] . ' ' . $postulante['apellido_materno'] . ', ' . $postulante['nombres'])
    : '';
$dniOculto = $postulante
    ? substr((string) $postulante['dni'], 0, 2) . '****' . substr((string) $postulante['dni'], -2)
    : '';
$activo = $postulante !== null && (int) $postulante['estado'] === 1;
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verificación pública del carnet</title>
<style>
:root{--azul:#063b70;--azul2:#0874c9;--verde:#198754;--rojo:#b42318;--fondo:#eef3f8;--texto:#17212b}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(145deg,var(--azul),var(--azul2));font-family:Arial,Helvetica,sans-serif;color:var(--texto);padding:24px}.contenedor{max-width:780px;margin:auto}.tarjeta{background:#fff;border-radius:22px;overflow:hidden;box-shadow:0 22px 60px rgba(0,0,0,.25)}.cabecera{padding:28px;text-align:center;color:#fff;background:linear-gradient(135deg,var(--azul),#0b5d9e)}.logo{width:88px;height:88px;object-fit:contain;background:#fff;border-radius:50%;padding:7px}.cabecera h1{font-size:24px;margin:12px 0 4px}.cabecera p{margin:0;opacity:.9}.contenido{padding:30px}.estado{text-align:center;margin-bottom:24px}.sello{width:74px;height:74px;border-radius:50%;display:inline-grid;place-items:center;font-size:38px;color:#fff;background:var(--verde)}.sello.error{background:var(--rojo)}.estado h2{margin:12px 0 4px;color:var(--verde)}.estado h2.error{color:var(--rojo)}.grid{display:grid;grid-template-columns:190px 1fr;gap:28px;align-items:center}.foto{width:180px;height:220px;object-fit:cover;border:1px solid #ccd6e0;border-radius:14px;padding:4px;background:#fff}.dato{padding:10px 0;border-bottom:1px solid #e6ebf0}.dato small{display:block;color:#6b7785;font-size:11px;font-weight:bold;letter-spacing:.08em}.dato strong{display:block;margin-top:4px;line-height:1.35}.badge{display:inline-block;padding:6px 10px;border-radius:999px;color:#fff;background:var(--azul2);font-size:13px}.badge.inactivo{background:var(--rojo)}.pie{padding:18px 30px;text-align:center;background:#f7f9fb;color:#687482;font-size:12px;border-top:1px solid #e5eaf0}@media(max-width:620px){body{padding:12px}.contenido{padding:22px}.grid{grid-template-columns:1fr;text-align:center}.foto{margin:auto}.dato{text-align:left}.cabecera h1{font-size:20px}}
</style>
</head>
<body>
<div class="contenedor"><main class="tarjeta">
<header class="cabecera"><img class="logo" src="<?= ePublico($logo) ?>" alt="Logo institucional"><h1><?= ePublico($configuracion['nombre_institucion'] ?? INSTITUCION) ?></h1><p>Verificación pública y oficial del carnet de admisión</p></header>
<section class="contenido">
<?php if ($postulante === null): ?>
<div class="estado"><div class="sello error">×</div><h2 class="error">Carnet no válido</h2><p><?= ePublico($error) ?></p></div>
<?php else: ?>
<div class="estado"><div class="sello">✓</div><h2>Carnet verificado</h2><p>La información coincide con el registro oficial del sistema.</p></div>
<div class="grid"><div><img class="foto" src="<?= ePublico($foto) ?>" alt="Fotografía del postulante"></div><div>
<div class="dato"><small>CÓDIGO</small><strong><?= ePublico($postulante['codigo_postulante']) ?></strong></div>
<div class="dato"><small>POSTULANTE</small><strong><?= ePublico($nombreCompleto) ?></strong></div>
<div class="dato"><small>DNI</small><strong><?= ePublico($dniOculto) ?></strong></div>
<div class="dato"><small>PROGRAMA DE ESTUDIOS</small><strong><?= ePublico($postulante['codigo_carrera'] . ' - ' . $postulante['carrera']) ?></strong></div>
<div class="dato"><small>ESTADO DE POSTULACIÓN</small><strong><span class="badge<?= $activo ? '' : ' inactivo' ?>"><?= ePublico($activo ? $postulante['estado_postulacion'] : 'INACTIVO') ?></span></strong></div>
<?php if ($postulante['puntaje'] !== null): ?><div class="dato"><small>RESULTADO DEL EXAMEN</small><strong><?= ePublico(number_format((float) $postulante['puntaje'], 2)) ?> puntos · <?= ePublico($postulante['resultado']) ?></strong></div><?php endif; ?>
<div class="dato"><small>FECHA DE REGISTRO</small><strong><?= ePublico(date('d/m/Y', strtotime((string) $postulante['fecha_registro']))) ?></strong></div>
</div></div>
<?php endif; ?>
</section>
<footer class="pie">Consulta generada el <?= ePublico(date('d/m/Y H:i')) ?> · No muestra el DNI completo por protección de datos personales.</footer>
</main></div>
</body>
</html>
