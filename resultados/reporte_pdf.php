<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: resultados/reporte_pdf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/permisos.php';

verificarSesion();
administradorDocente();

$pdo = Conexion::obtener();

function eReporte(mixed $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function usuarioReporte(array $sesion): string
{
    foreach (['nombre_completo', 'nombre', 'usuario'] as $campo) {
        if (!isset($sesion[$campo])) {
            continue;
        }
        $valor = $sesion[$campo];
        if (is_array($valor)) {
            foreach (['nombre_completo', 'nombre', 'usuario'] as $subcampo) {
                if (!empty($valor[$subcampo])) {
                    return trim((string)$valor[$subcampo]);
                }
            }
        } elseif (trim((string)$valor) !== '') {
            return trim((string)$valor);
        }
    }
    return 'Usuario del sistema';
}

$configuracion = [];
try {
    $configuracion = $pdo->query('SELECT * FROM configuracion ORDER BY id_configuracion ASC LIMIT 1')
        ->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $configuracion = [];
}

$institucion = trim((string)($configuracion['nombre_institucion'] ?? 'IESTP Huancané'));
$sistema = trim((string)($configuracion['nombre_sistema'] ?? 'Sistema de Gestión de Admisión'));
$periodo = trim((string)($configuracion['periodo_admision'] ?? date('Y')));
$direccion = trim((string)($configuracion['direccion'] ?? 'Huancané - Puno - Perú'));
$telefono = trim((string)($configuracion['telefono'] ?? ''));
$correo = trim((string)($configuracion['correo'] ?? ''));
$paginaWeb = trim((string)($configuracion['pagina_web'] ?? ''));
$responsable = trim((string)($configuracion['nombre_director'] ?? $configuracion['presidente_admision'] ?? ''));
$colorPrincipal = trim((string)($configuracion['color_principal'] ?? '#0d47a1'));
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $colorPrincipal)) {
    $colorPrincipal = '#0d47a1';
}

$logo = '';
foreach ([(string)($configuracion['logo'] ?? ''), 'img/logo.jpg', 'img/logo.png', 'assets/img/logo.png'] as $candidato) {
    $relativo = ltrim(str_replace('\\', '/', trim($candidato)), '/');
    if ($relativo !== '' && is_file(__DIR__ . '/../' . $relativo)) {
        $logo = URL_BASE . $relativo;
        break;
    }
}

$sql = "SELECT
            p.codigo_postulante,
            p.dni,
            p.apellido_paterno,
            p.apellido_materno,
            p.nombres,
            c.codigo AS codigo_carrera,
            c.nombre AS carrera,
            e.puntaje,
            e.resultado,
            p.estado_postulacion,
            e.fecha_examen
        FROM examenes e
        INNER JOIN postulantes p ON p.id_postulante = e.id_postulante
        INNER JOIN carreras c ON c.id_carrera = p.id_carrera
        WHERE p.estado = 1
        ORDER BY e.puntaje DESC, p.apellido_paterno ASC, p.apellido_materno ASC, p.nombres ASC";

$resultados = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
$usuario = usuarioReporte($_SESSION);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Resultados del examen de admisión</title>
<style>
:root{--azul:<?=eReporte($colorPrincipal)?>;--verde:#16833a;--rojo:#d71920;--borde:#cbd3dc}
*{box-sizing:border-box}
body{margin:0;background:#e8ebef;font-family:Arial,Helvetica,sans-serif;color:#111}
.acciones{width:210mm;margin:10px auto;display:flex;justify-content:space-between;gap:8px}
.btn{display:inline-block;border:0;border-radius:5px;padding:9px 15px;text-decoration:none;color:#fff;font-weight:700;font-size:13px;cursor:pointer}
.btn-volver{background:#687482}.btn-imprimir{background:var(--azul)}
.hoja{width:210mm;min-height:297mm;margin:0 auto 18px;background:#fff;padding:8mm 7mm 7mm;box-shadow:0 4px 18px rgba(0,0,0,.18);display:flex;flex-direction:column}
.cabecera{display:grid;grid-template-columns:24mm 1fr 37mm;align-items:start;gap:4mm}
.logo{width:22mm;height:22mm;object-fit:contain}
.cabecera-centro{text-align:center}
.institucion{font-size:21px;font-weight:800;color:var(--azul);margin:0 0 3px}
.sistema{font-size:12px;margin:0 0 7px}
.titulo{font-size:18px;font-weight:800;margin:0 0 5px}
.periodo{font-size:11px;margin:0}
.meta{font-size:9px;line-height:1.6;padding-top:2px}
.meta strong{display:inline-block;min-width:42px}
.linea{height:2px;background:var(--azul);margin:6mm 0 4mm}
.tabla-wrap{width:100%}
table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:7.2px}
th{background:var(--azul);color:#fff;border:1px solid #fff;padding:4px 2px;text-align:center;vertical-align:middle}
td{border:1px solid var(--borde);padding:3px 3px;vertical-align:middle;word-break:normal;overflow-wrap:anywhere;line-height:1.25}
tbody tr:nth-child(even){background:#f7f9fb}
.c{text-align:center}.b{font-weight:700}
.estado-ok{color:var(--verde);font-weight:800}.estado-no{color:var(--rojo);font-weight:800}.estado-pendiente{color:#9a6500;font-weight:800}
.firma{margin-top:auto;text-align:center;padding-top:9mm;font-size:9px}
.firma-linea{width:58mm;border-top:1px solid #111;margin:0 auto 3px}
.firma strong{font-size:9.5px}
.pie{margin-top:7mm;border-top:2px solid var(--azul);padding-top:3mm;text-align:center;font-size:8px;color:#333}
.sin-registros{text-align:center;padding:20px;font-size:10px}
@media(max-width:850px){.acciones,.hoja{width:96%}.hoja{min-height:auto;padding:18px}.cabecera{grid-template-columns:70px 1fr}.meta{grid-column:1/-1;text-align:center}.tabla-wrap{overflow:auto}table{min-width:900px}}
@media print{
 @page{size:A4 portrait;margin:6mm}
 body{background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}
 .no-print{display:none!important}
 .hoja{width:auto;min-height:285mm;margin:0;padding:0;box-shadow:none}
 thead{display:table-header-group}
 tfoot{display:table-footer-group}
 tr{page-break-inside:avoid}
 table{font-size:7px}
 th{padding:4px 2px}
 td{padding:3px 2px}
 .firma{page-break-inside:avoid}
}
</style>
</head>
<body>
<div class="acciones no-print">
    <a class="btn btn-volver" href="<?=eReporte(URL_BASE . 'resultados/listar.php')?>">← Volver</a>
    <button class="btn btn-imprimir" type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
</div>

<main class="hoja">
    <header class="cabecera">
        <div><?php if ($logo !== ''): ?><img class="logo" src="<?=eReporte($logo)?>" alt="Logo institucional"><?php endif; ?></div>
        <div class="cabecera-centro">
            <h1 class="institucion"><?=eReporte(mb_strtoupper($institucion, 'UTF-8'))?></h1>
            <p class="sistema"><?=eReporte($sistema)?></p>
            <h2 class="titulo">RESULTADOS DEL EXAMEN DE ADMISIÓN</h2>
            <p class="periodo">Periodo de admisión: <strong><?=eReporte($periodo)?></strong></p>
        </div>
        <div class="meta">
            <strong>Fecha:</strong> <?=date('d/m/Y')?><br>
            <strong>Hora:</strong> <?=date('H:i:s')?><br>
            <strong>Usuario:</strong> <?=eReporte($usuario)?><br>
            <strong>Reporte:</strong> General
        </div>
    </header>

    <div class="linea"></div>

    <div class="tabla-wrap">
        <table>
            <colgroup>
                <col style="width:4%"><col style="width:10%"><col style="width:8%"><col style="width:18%"><col style="width:25%"><col style="width:8%"><col style="width:10%"><col style="width:10%"><col style="width:7%">
            </colgroup>
            <thead>
                <tr>
                    <th>N.º</th><th>Código</th><th>DNI</th><th>Apellidos y nombres</th><th>Carrera</th><th>Puntaje</th><th>Resultado</th><th>Estado</th><th>Fecha</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$resultados): ?>
                <tr><td colspan="9" class="sin-registros">No existen resultados registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($resultados as $indice => $fila):
                $nombre = trim($fila['apellido_paterno'] . ' ' . $fila['apellido_materno'] . ', ' . $fila['nombres']);
                $resultado = mb_strtoupper(trim((string)$fila['resultado']), 'UTF-8');
                $estado = mb_strtoupper(trim((string)$fila['estado_postulacion']), 'UTF-8');
                $claseResultado = $resultado === 'APROBADO' ? 'estado-ok' : ($resultado === 'DESAPROBADO' ? 'estado-no' : 'estado-pendiente');
                $claseEstado = $estado === 'ADMITIDO' ? 'estado-ok' : ($estado === 'NO ADMITIDO' ? 'estado-no' : 'estado-pendiente');
                $fecha = !empty($fila['fecha_examen']) ? date('d/m/Y', strtotime((string)$fila['fecha_examen'])) : '';
            ?>
                <tr>
                    <td class="c"><?=$indice + 1?></td>
                    <td class="c"><?=eReporte($fila['codigo_postulante'])?></td>
                    <td class="c"><?=eReporte($fila['dni'])?></td>
                    <td><?=eReporte(mb_strtoupper($nombre, 'UTF-8'))?></td>
                    <td><?=eReporte($fila['codigo_carrera'] . ' - ' . $fila['carrera'])?></td>
                    <td class="c b"><?=number_format((float)$fila['puntaje'], 2)?></td>
                    <td class="c <?=$claseResultado?>"><?=eReporte($resultado !== '' ? $resultado : 'PENDIENTE')?></td>
                    <td class="c <?=$claseEstado?>"><?=eReporte($estado !== '' ? $estado : 'EVALUADO')?></td>
                    <td class="c"><?=eReporte($fecha)?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <section class="firma">
        <div class="firma-linea"></div>
        <strong><?=eReporte($responsable !== '' ? $responsable : 'Responsable del Proceso de Admisión')?></strong><br>
        <?php if ($responsable !== ''): ?>Responsable del Proceso de Admisión<?php endif; ?>
    </section>

    <footer class="pie">
        <?=eReporte($direccion)?>
        <?php if ($telefono !== ''): ?> · <?=eReporte($telefono)?><?php endif; ?>
        <?php if ($correo !== ''): ?> · <?=eReporte($correo)?><?php endif; ?>
        <?php if ($paginaWeb !== ''): ?> · <?=eReporte($paginaWeb)?><?php endif; ?>
    </footer>
</main>
</body>
</html>
