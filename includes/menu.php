<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: includes/menu.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

function menuValorSesion(mixed $valor, string $predeterminado): string
{
    if (is_string($valor) || is_numeric($valor)) {
        $texto = trim((string) $valor);
        return $texto !== "" ? $texto : $predeterminado;
    }
    if (is_array($valor)) {
        foreach (["nombre", "nombre_completo", "usuario", "rol"] as $clave) {
            if (isset($valor[$clave]) && (is_string($valor[$clave]) || is_numeric($valor[$clave]))) {
                $texto = trim((string) $valor[$clave]);
                if ($texto !== "") return $texto;
            }
        }
    }
    return $predeterminado;
}

$nombreUsuario = menuValorSesion(
    $_SESSION["nombre"] ?? $_SESSION["nombre_completo"] ?? $_SESSION["usuario"] ?? null,
    "Usuario"
);

$rolUsuario = rolActual();
$rutaActual = str_replace("\\", "/", (string) ($_SERVER["SCRIPT_NAME"] ?? ""));

function menuActivo(string $fragmento): string
{
    global $rutaActual;
    return str_contains($rutaActual, $fragmento) ? " active" : "";
}

function menuGrupoActivo(array $fragmentos): string
{
    global $rutaActual;
    foreach ($fragmentos as $fragmento) {
        if (str_contains($rutaActual, $fragmento)) {
            return " active";
        }
    }
    return "";
}

$puedeDashboard = tienePermiso("dashboard.ver") || esAdministrador();
$puedeVerPostulantes = tienePermiso("postulantes.ver");
$puedeCrearPostulantes = tienePermiso("postulantes.crear");
$puedeCarnets = tienePermiso("postulantes.carnet") || tienePermiso("carnets.ver");
$puedeVerResultados = tienePermiso("resultados.ver");
$puedeCrearResultados = tienePermiso("resultados.crear");
$puedeAsignarVacantes = tienePermiso("resultados.asignar_vacantes");
$puedeConsultarNotas = tienePermiso("consultas.nota") || $puedeVerResultados;
$puedeVerPagos = tienePermiso("pagos.ver");
$puedeCrearPagos = tienePermiso("pagos.crear");
$puedeCerrarCaja = tienePermiso("caja.cerrar");
$puedeVerReportes = tienePermiso("reportes.ver");
$puedeReportesAvanzados = tienePermiso("reportes.avanzados");
$puedeVerDirector = tienePermiso("director.ver");
$puedeVerCarreras = tienePermiso("carreras.ver");
$puedeAdministrarUsuarios = esAdministrador();
$puedeVerConfiguracion = esAdministrador();
$puedeVerAuditoria = tienePermiso("auditoria.ver");
$puedeVerRespaldos = tienePermiso("respaldos.ver");
$puedeVerMonitor = tienePermiso("monitor.ver");

$mostrarAdmision = $puedeVerPostulantes || $puedeVerResultados || $puedeConsultarNotas || $puedeCarnets;
$mostrarCaja = $puedeVerPagos || $puedeCerrarCaja;
$mostrarReportes = $puedeVerReportes || $puedeReportesAvanzados || $puedeVerDirector;
?>

<nav class="navbar navbar-expand-xl navbar-dark app-navbar shadow-sm sticky-top" aria-label="Menú principal">
    <div class="container-fluid px-xl-4">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= URL_BASE ?>dashboard/index.php">
            <span class="app-brand-icon"><i class="fa-solid fa-graduation-cap"></i></span>
            <span class="app-brand-text">
                <span>Admisión IESTP</span>
                <small>Huancané</small>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
                aria-controls="menuPrincipal" aria-expanded="false" aria-label="Mostrar u ocultar menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPrincipal">
            <ul class="navbar-nav me-auto mb-2 mb-xl-0 app-main-menu">
                <?php if ($puedeDashboard): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= menuActivo('/dashboard/') ?>" href="<?= URL_BASE ?>dashboard/index.php">
                            <i class="fa-solid fa-house"></i><span>Dashboard</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($mostrarAdmision): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?= menuGrupoActivo(['/postulantes/', '/resultados/', '/carnets/', '/consulta_notas.php']) ?>"
                           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-user-graduate"></i><span>Admisión</span>
                        </a>
                        <ul class="dropdown-menu app-dropdown-menu">
                            <li><h6 class="dropdown-header">Postulantes</h6></li>
                            <?php if ($puedeCrearPostulantes): ?>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>postulantes/registrar.php"><i class="fa-solid fa-user-plus"></i>Registrar postulante</a></li>
                            <?php endif; ?>
                            <?php if ($puedeVerPostulantes): ?>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>postulantes/listar.php"><i class="fa-solid fa-users"></i>Lista de postulantes</a></li>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>postulantes/buscar.php"><i class="fa-solid fa-magnifying-glass"></i>Buscar postulante</a></li>
                            <?php endif; ?>
                            <?php if ($puedeVerResultados || $puedeConsultarNotas): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><h6 class="dropdown-header">Exámenes y resultados</h6></li>
                                <?php if ($puedeCrearResultados): ?>
                                    <li><a class="dropdown-item" href="<?= URL_BASE ?>resultados/registrar.php"><i class="fa-solid fa-pen-to-square"></i>Registrar examen</a></li>
                                <?php endif; ?>
                                <?php if ($puedeVerResultados): ?>
                                    <li><a class="dropdown-item" href="<?= URL_BASE ?>resultados/listar.php"><i class="fa-solid fa-table-list"></i>Resultados</a></li>
                                    <li><a class="dropdown-item" href="<?= URL_BASE ?>resultados/ranking.php"><i class="fa-solid fa-ranking-star"></i>Ranking de admisión</a></li>
                                <?php endif; ?>
                                <?php if ($puedeAsignarVacantes): ?>
                                    <li><a class="dropdown-item" href="<?= URL_BASE ?>resultados/asignar_vacantes.php"><i class="fa-solid fa-check-double"></i>Asignar vacantes</a></li>
                                <?php endif; ?>
                                <?php if ($puedeConsultarNotas): ?>
                                    <li><a class="dropdown-item" href="<?= URL_BASE ?>consulta_notas.php"><i class="fa-solid fa-magnifying-glass-chart"></i>Consultar nota</a></li>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($puedeCarnets): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>carnets/index.php"><i class="fa-solid fa-id-card"></i>Carnets y constancias</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($mostrarCaja): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?= menuGrupoActivo(['/pagos/', '/caja/']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-regular fa-credit-card"></i><span>Pagos</span>
                        </a>
                        <ul class="dropdown-menu app-dropdown-menu">
                            <?php if ($puedeVerPagos): ?>
                                                                <li><a class="dropdown-item" href="<?= URL_BASE ?>pagos/estado.php"><i class="fa-solid fa-receipt"></i>Estado de pagos</a></li>
                            <?php endif; ?>
                            <?php if ($puedeCrearPagos): ?>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>pagos/registrar.php"><i class="fa-solid fa-money-check-dollar"></i>Registrar pago</a></li>
                            <?php endif; ?>
                            <?php if ($puedeCerrarCaja): ?>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>caja/cierre.php"><i class="fa-solid fa-scale-balanced"></i>Cierre y arqueo de caja</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($mostrarReportes): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?= menuGrupoActivo(['/reportes', '/director/']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-chart-column"></i><span>Reportes</span>
                        </a>
                        <ul class="dropdown-menu app-dropdown-menu">
                            <?php if ($puedeVerReportes): ?>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>reportes.php"><i class="fa-solid fa-file-lines"></i>Reportes generales</a></li>
                            <?php endif; ?>
                            <?php if ($puedeReportesAvanzados): ?>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>reportes_avanzados/index.php"><i class="fa-solid fa-chart-pie"></i>Reportes avanzados</a></li>
                            <?php endif; ?>
                            <?php if ($puedeVerDirector): ?>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>director/index.php"><i class="fa-solid fa-chart-line"></i>Panel del director</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($puedeVerCarreras): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?= menuActivo('/carreras/') ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-building-columns"></i><span>Académico</span>
                        </a>
                        <ul class="dropdown-menu app-dropdown-menu">
                            <li><a class="dropdown-item" href="<?= URL_BASE ?>carreras/listar.php"><i class="fa-solid fa-graduation-cap"></i>Carreras y vacantes</a></li>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($puedeAdministrarUsuarios): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?= menuGrupoActivo(['/usuarios/', '/roles/']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-users-gear"></i><span>Usuarios</span>
                        </a>
                        <ul class="dropdown-menu app-dropdown-menu">
                            <li><a class="dropdown-item" href="<?= URL_BASE ?>usuarios/listar.php"><i class="fa-solid fa-users"></i>Usuarios, roles y accesos</a></li>
                            <li><a class="dropdown-item" href="<?= URL_BASE ?>usuarios/registrar.php"><i class="fa-solid fa-user-plus"></i>Nuevo usuario</a></li>
                            <li><a class="dropdown-item" href="<?= URL_BASE ?>roles/index.php"><i class="fa-solid fa-shield-halved"></i>Roles y permisos</a></li>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($puedeVerConfiguracion): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?= menuGrupoActivo(['/configuracion/', '/carrusel_login/', '/administracion/respaldos/']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-sliders"></i><span>Configuración</span>
                        </a>
                        <ul class="dropdown-menu app-dropdown-menu">
                            <li><a class="dropdown-item" href="<?= URL_BASE ?>configuracion/index.php"><i class="fa-solid fa-building"></i>Datos institucionales</a></li>
                            <li><a class="dropdown-item" href="<?= URL_BASE ?>carrusel_login/index.php"><i class="fa-regular fa-images"></i>Portada y carrusel</a></li>
                            <li><a class="dropdown-item" href="<?= URL_BASE ?>configuracion/diagnostico.php"><i class="fa-solid fa-stethoscope"></i>Mantenimiento y diagnóstico</a></li>
                            <?php if ($puedeVerRespaldos): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>administracion/respaldos/index.php"><i class="fa-solid fa-database"></i>Copias de seguridad</a></li>
                            <?php endif; ?>
                            <?php if ($puedeVerMonitor): ?>
                                <li><a class="dropdown-item" href="<?= URL_BASE ?>administracion/respaldos/monitor.php"><i class="fa-solid fa-heart-pulse"></i>Monitor del sistema</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a class="nav-link<?= menuActivo('/ia/') ?>" href="<?= URL_BASE ?>ia/index.php">
                        <i class="fa-solid fa-wand-magic-sparkles"></i><span>IA</span>
                    </a>
                </li>

                <?php if ($puedeVerAuditoria): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= menuActivo('/auditoria/') ?>" href="<?= URL_BASE ?>auditoria/index.php">
                            <i class="fa-solid fa-clipboard-list"></i><span>Auditoría</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2 app-user-area">
                <button type="button" class="btn btn-sm app-theme-button" id="themeToggle" title="Cambiar tema" aria-label="Cambiar tema">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <div class="dropdown">
                    <button class="btn app-user-button dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="app-user-avatar"><i class="fa-solid fa-user"></i></span>
                        <span class="app-user-copy d-none d-lg-flex">
                            <strong><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($rolUsuario, ENT_QUOTES, 'UTF-8') ?></small>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end app-dropdown-menu">
                        <li><a class="dropdown-item" href="<?= URL_BASE ?>cambiar_password.php"><i class="fa-solid fa-key"></i>Cambiar contraseña</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= URL_BASE ?>logout.php"><i class="fa-solid fa-right-from-bracket"></i>Cerrar sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
