<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_lib/plantilla_html.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);

function reporteUsuario(array $sesion): string
{
    foreach (['nombre_completo','nombre','usuario'] as $clave) {
        if (!array_key_exists($clave, $sesion)) continue;
        $valor = $sesion[$clave];
        if (is_scalar($valor)) {
            $texto = trim((string)$valor);
            if ($texto !== '') return $texto;
        }
        if (is_array($valor)) {
            foreach (['nombre_completo','nombre','usuario'] as $sub) {
                if (isset($valor[$sub]) && is_scalar($valor[$sub])) {
                    $texto = trim((string)$valor[$sub]);
                    if ($texto !== '') return $texto;
                }
            }
        }
    }
    return 'Usuario del sistema';
}

function reporteConfiguracion(PDO $pdo): array
{
    $base = [
        'nombre_institucion' => 'INSTITUTO DE EDUCACIÓN SUPERIOR TECNOLÓGICO PÚBLICO “HUANCANÉ”',
        'nombre_sistema' => 'Sistema de Gestión de Admisión',
        'logo' => 'img/logo.jpg',
        'periodo_admision' => date('Y')
    ];
    try {
        $fila = $pdo->query("SELECT * FROM configuracion ORDER BY id_configuracion ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if ($fila) $base = array_merge($base, $fila);
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
    return $base;
}

function reporteLogo(array $cfg): string
{
    $rel = trim((string)($cfg['logo'] ?? ''));
    $rel = ltrim(str_replace('\\','/',$rel), '/');
    if ($rel !== '' && is_file(__DIR__.'/../'.$rel)) return URL_BASE.$rel;
    foreach (['img/logo.jpg','img/logo.png','assets/img/logo.png'] as $alt) {
        if (is_file(__DIR__.'/../'.$alt)) return URL_BASE.$alt;
    }
    return '';
}

function e(mixed $valor): string
{
    if (is_array($valor) || is_object($valor)) return '';
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function reporteColor(mixed $valor, string $predeterminado): string
{
    $color = trim((string)$valor);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : $predeterminado;
}

function reporteInicio(PDO $pdo, string $titulo, string $orientacion = 'config', string $subtitulo = ''): void
{
    $cfg = reporteConfiguracion($pdo);
    $GLOBALS['reporte_cfg'] = $cfg;
    $logo = reporteLogo($cfg);
    $usuario = reporteUsuario($_SESSION ?? []);
    $institucion = trim((string)($cfg['nombre_institucion'] ?? ''));
    if ($institucion === '') $institucion = 'INSTITUTO DE EDUCACIÓN SUPERIOR TECNOLÓGICO PÚBLICO “HUANCANÉ”';
    $sistema = trim((string)($cfg['nombre_sistema'] ?? 'Sistema de Gestión de Admisión'));
    $orientacionCfg = strtoupper(trim((string)($cfg['orientacion_reportes'] ?? 'VERTICAL')));
    if ($orientacion === 'config') {
        $orientacion = in_array($orientacionCfg, ['HORIZONTAL','L','LANDSCAPE'], true) ? 'landscape' : 'portrait';
    }
    $orientacion = in_array(strtolower($orientacion), ['landscape','horizontal','l'], true) ? 'landscape' : 'portrait';
    $pageSize = $orientacion === 'portrait' ? 'A4 portrait' : 'A4 landscape';
    $colorPrincipal = reporteColor($cfg['color_principal'] ?? null, '#073d82');
    $colorSecundario = reporteColor($cfg['color_secundario'] ?? null, '#0d4e9d');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($titulo)?></title>
<style>
:root{--azul:<?=$colorPrincipal?>;--azul2:<?=$colorSecundario?>;--borde:#9db9da;--fondo:#e7e9ed;--verde:#0b9b4a;--rojo:#e33243;--gris:#f2f6fa}
*{box-sizing:border-box}body{margin:0;background:var(--fondo);font-family:Arial,Helvetica,sans-serif;color:#052653}.barra{width:min(1120px,96%);margin:0 auto;padding:0 0 10px;display:flex;justify-content:space-between;gap:10px}.btn{border:0;border-radius:6px;padding:10px 16px;color:#fff;text-decoration:none;font-weight:700;cursor:pointer;font-size:13px}.btn-volver{background:#657183}.btn-imprimir{background:#06438d}.hoja{width:297mm;min-height:210mm;margin:10px auto 24px;background:#fff;padding:10mm 8mm;box-shadow:0 5px 22px rgba(0,0,0,.18)}.hoja.portrait{width:210mm;min-height:297mm;padding:9mm 8mm}.cabecera{display:grid;grid-template-columns:95px 1fr 95px;align-items:center;gap:8px}.logo{width:78px;height:78px;object-fit:contain}.cabecera-centro{text-align:center;line-height:1.08}.republica{font-size:15px;font-weight:900}.ministerio{font-size:12px;font-weight:900}.direccion{font-size:10px;font-weight:700;margin-top:3px}.institucion{font-size:15px;font-weight:900;margin-top:5px}.sistema{font-size:12px;font-weight:700;margin-top:7px}.meta{font-size:10px;line-height:1.55;text-align:left}.doble-linea{border-top:4px solid var(--azul);border-bottom:1px solid var(--azul);height:7px;margin:8px 0}.titulo{background:var(--azul);color:#fff;text-align:center;font-weight:900;font-size:18px;letter-spacing:.3px;padding:10px;border-radius:4px;margin-bottom:12px}.subtitulo{text-align:center;font-size:11px;margin:-5px 0 10px;font-weight:700}.kpis{display:grid;grid-template-columns:repeat(var(--cols,3),1fr);gap:14px;margin-bottom:14px}.kpi{display:grid;grid-template-columns:44% 56%;border:1px solid var(--borde);border-radius:5px;overflow:hidden;min-height:58px}.kpi .etiqueta{background:var(--azul2);color:white;display:flex;align-items:center;justify-content:center;gap:7px;font-size:13px;font-weight:900;padding:8px}.kpi.verde .etiqueta{background:var(--verde)}.kpi.rojo .etiqueta{background:var(--rojo)}.kpi.naranja .etiqueta{background:#d97706}.kpi .valor{display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:900;background:#fff}.tabla-wrap{width:100%;overflow:hidden;border-radius:5px;border:1px solid var(--azul2)}table{border-collapse:collapse;width:100%;table-layout:fixed;font-size:8px}thead th{background:var(--azul2);color:#fff;padding:6px 3px;text-align:center;border-right:1px solid #d8e5f4;font-weight:900}tbody td{padding:5px 3px;border-right:1px solid var(--borde);border-top:1px solid var(--borde);vertical-align:middle;word-wrap:break-word}tbody tr:nth-child(even){background:#edf3f9}.centrar{text-align:center}.derecha{text-align:right}.negrita{font-weight:900}.badge{display:inline-block;color:#fff;border-radius:4px;padding:6px 8px;font-weight:900;font-size:9px;white-space:nowrap}.badge.ok{background:var(--verde)}.badge.no{background:var(--rojo)}.badge.info{background:var(--azul2)}.resumenes{display:grid;grid-template-columns:repeat(var(--rcols,2),1fr);gap:12px;margin-top:12px}.resumen{border:1px solid var(--borde);border-radius:5px;background:var(--gris);text-align:center;padding:9px;font-size:9px;font-weight:900}.resumen strong{display:block;font-size:17px;margin-top:4px}.pie-datos{display:grid;grid-template-columns:repeat(5,1fr);border:1px solid var(--borde);border-radius:5px;overflow:hidden;margin-top:12px;font-size:8px}.pie-datos div{padding:8px;border-right:1px solid var(--borde)}.pie-datos div:last-child{border-right:0}.pie-datos strong{display:block;margin-bottom:3px}.firma{text-align:center;margin-top:15px;font-size:9px}.firma .linea{width:210px;border-top:1px solid #111;margin:0 auto 4px}.lema{border-top:2px solid var(--azul2);margin-top:11px;padding-top:7px;text-align:center;font-size:9px;font-style:italic;font-weight:700}.vacio{text-align:center;padding:28px;font-weight:700;color:#64748b}.nota{font-size:9px;margin:8px 0;color:#334155}
@media(max-width:900px){.hoja,.hoja.portrait{width:96%;min-height:auto;padding:18px}.cabecera{grid-template-columns:90px 1fr}.meta{grid-column:1/-1;text-align:center}.kpis{grid-template-columns:1fr 1fr!important}.tabla-wrap{overflow:auto}table{min-width:900px}}
@media print{@page{size:<?=$pageSize?>;margin:7mm}body{background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-print{display:none!important}.hoja,.hoja.portrait{width:auto;min-height:auto;margin:0;padding:0;box-shadow:none}.titulo,.kpi .etiqueta,thead th,.badge{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style>
</head>
<body>
<div class="barra no-print"><a class="btn btn-volver" href="<?=e(URL_BASE.'reportes.php')?>">← Volver a reportes</a><button class="btn btn-imprimir" onclick="window.print()">Imprimir / Guardar PDF</button></div>
<main class="hoja <?=$orientacion === 'portrait' ? 'portrait' : ''?>">
<header class="cabecera">
<div class="centrar"><?php if($logo!==''):?><img class="logo" src="<?=e($logo)?>" alt="Logo"><?php endif;?></div>
<div class="cabecera-centro"><div class="republica">REPÚBLICA DEL PERÚ</div><div class="ministerio">MINISTERIO DE EDUCACIÓN</div><div class="direccion">DIRECCIÓN REGIONAL DE EDUCACIÓN PUNO</div><div class="institucion"><?=e(mb_strtoupper($institucion,'UTF-8'))?></div><div class="sistema"><?=e($sistema)?></div></div>
<div class="meta"><strong>Fecha:</strong> <?=date('d/m/Y')?><br><strong>Hora:</strong> <?=date('H:i:s')?><br><strong>Usuario:</strong><br><?=e($usuario)?></div>
</header>
<div class="doble-linea"></div><div class="titulo"><?=e(mb_strtoupper($titulo,'UTF-8'))?></div><?php if($subtitulo!==''):?><div class="subtitulo"><?=e($subtitulo)?></div><?php endif;?>
<?php
}

function reporteFin(int $total, string $etiquetaTotal = 'TOTAL DE REGISTROS'): void
{
    $cfg = $GLOBALS['reporte_cfg'] ?? [];
    $responsable = trim((string)($cfg['nombre_director'] ?? $cfg['presidente_admision'] ?? ''));
    $cargo = $responsable !== '' ? 'Responsable institucional' : 'Firma y Sello del Responsable';
    $lema = trim((string)($cfg['lema_institucional'] ?? ''));
    if ($lema === '') $lema = 'Educación de calidad para formar profesionales técnicos competitivos';
    $pie = trim((string)($cfg['pie_reportes'] ?? ''));
    $firmaRel = ltrim(str_replace('\\','/', trim((string)($cfg['firma_director'] ?? ''))), '/');
    $firmaUrl = ($firmaRel !== '' && is_file(__DIR__.'/../'.$firmaRel)) ? URL_BASE.$firmaRel : '';
    ?>
<div class="pie-datos"><div><strong>FECHA DE EMISIÓN</strong><?=date('d/m/Y')?></div><div><strong>HORA DE EMISIÓN</strong><?=date('H:i:s')?></div><div><strong>USUARIO QUE GENERÓ</strong><?=e(reporteUsuario($_SESSION ?? []))?></div><div><strong><?=e($etiquetaTotal)?></strong><?=$total?></div><div><strong>PÁGINA</strong>1</div></div>
<div class="firma"><?php if($firmaUrl!==''):?><img src="<?=e($firmaUrl)?>" alt="Firma" style="max-width:150px;max-height:55px;display:block;margin:0 auto 3px"><?php endif;?><div class="linea"></div><strong><?=e($responsable !== '' ? $responsable : $cargo)?></strong><br><?=e($responsable !== '' ? $cargo : 'Sistema de Gestión de Admisión')?></div>
<?php if($pie!==''):?><div class="nota centrar"><?=e($pie)?></div><?php endif;?>
<div class="lema">“<?=e($lema)?>”</div>
</main></body></html>
<?php
}
