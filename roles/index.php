<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: roles/index.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/permisos.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auditoria.php';

soloAdministrador();
$pdo = Conexion::obtener();

$idRolSeleccionado = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        validarCsrf();

        $accion = trim((string)($_POST['accion'] ?? ''));
        $idRol = filter_input(INPUT_POST, 'id_rol', FILTER_VALIDATE_INT) ?: 0;

        if ($accion === 'guardar_rol') {
            $nombre = preg_replace('/\s+/u', ' ', trim((string)($_POST['nombre'] ?? ''))) ?? '';
            $descripcion = trim((string)($_POST['descripcion'] ?? ''));
            $estado = isset($_POST['estado']) ? 1 : 0;

            if ($nombre === '' || mb_strlen($nombre) < 3 || mb_strlen($nombre) > 30) {
                throw new RuntimeException('El nombre del rol debe tener entre 3 y 30 caracteres.');
            }
            if (mb_strlen($descripcion) > 255) {
                throw new RuntimeException('La descripción no puede superar 255 caracteres.');
            }

            if ($idRol > 0) {
                $stmt = $pdo->prepare('SELECT nombre FROM roles WHERE id_rol = ? LIMIT 1');
                $stmt->execute([$idRol]);
                $rolAnterior = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$rolAnterior) {
                    throw new RuntimeException('El rol seleccionado no existe.');
                }
                if ((string)$rolAnterior['nombre'] === 'Administrador' && $estado !== 1) {
                    throw new RuntimeException('El rol Administrador no puede desactivarse.');
                }

                $stmt = $pdo->prepare('SELECT COUNT(*) FROM roles WHERE LOWER(nombre)=LOWER(?) AND id_rol<>?');
                $stmt->execute([$nombre, $idRol]);
                if ((int)$stmt->fetchColumn() > 0) {
                    throw new RuntimeException('Ya existe otro rol con ese nombre.');
                }

                $stmt = $pdo->prepare('UPDATE roles SET nombre=?, descripcion=?, estado=? WHERE id_rol=?');
                $stmt->execute([$nombre, $descripcion !== '' ? $descripcion : null, $estado, $idRol]);
                registrarAuditoria('ACTUALIZAR_ROL', 'Roles', 'Se actualizó el rol ' . $nombre, $idRol);
                $_SESSION['mensaje'] = 'Rol actualizado correctamente.';
            } else {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM roles WHERE LOWER(nombre)=LOWER(?)');
                $stmt->execute([$nombre]);
                if ((int)$stmt->fetchColumn() > 0) {
                    throw new RuntimeException('Ya existe un rol con ese nombre.');
                }
                $stmt = $pdo->prepare('INSERT INTO roles (nombre, descripcion, estado) VALUES (?, ?, ?)');
                $stmt->execute([$nombre, $descripcion !== '' ? $descripcion : null, $estado]);
                $idRol = (int)$pdo->lastInsertId();
                registrarAuditoria('CREAR_ROL', 'Roles', 'Se creó el rol ' . $nombre, $idRol);
                $_SESSION['mensaje'] = 'Rol creado correctamente.';
            }

            header('Location: ' . URL_BASE . 'roles/index.php?id=' . $idRol);
            exit();
        }

        if ($accion === 'guardar_permisos') {
            if ($idRol <= 0) {
                throw new RuntimeException('Seleccione un rol válido.');
            }

            $stmt = $pdo->prepare('SELECT nombre FROM roles WHERE id_rol=? LIMIT 1');
            $stmt->execute([$idRol]);
            $nombreRol = $stmt->fetchColumn();
            if ($nombreRol === false) {
                throw new RuntimeException('El rol seleccionado no existe.');
            }

            $permisos = $_POST['permisos'] ?? [];
            if (!is_array($permisos)) {
                $permisos = [];
            }
            $permisos = array_values(array_unique(array_filter(array_map('intval', $permisos), static fn(int $v): bool => $v > 0)));

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('DELETE FROM rol_permisos WHERE id_rol=?');
            $stmt->execute([$idRol]);

            if ((string)$nombreRol === 'Administrador') {
                $pdo->prepare('INSERT INTO rol_permisos (id_rol,id_permiso) SELECT ?, id_permiso FROM permisos')->execute([$idRol]);
            } elseif ($permisos !== []) {
                $validos = $pdo->query('SELECT id_permiso FROM permisos')->fetchAll(PDO::FETCH_COLUMN);
                $permitidos = array_flip(array_map('intval', $validos));
                $insertar = $pdo->prepare('INSERT INTO rol_permisos (id_rol,id_permiso) VALUES (?,?)');
                foreach ($permisos as $idPermiso) {
                    if (isset($permitidos[$idPermiso])) {
                        $insertar->execute([$idRol, $idPermiso]);
                    }
                }
            }
            $pdo->commit();

            registrarAuditoria('ACTUALIZAR_PERMISOS', 'Roles', 'Se actualizaron los permisos del rol ' . $nombreRol, $idRol, null, ['permisos' => $permisos]);
            $_SESSION['mensaje'] = 'Permisos actualizados correctamente. Los usuarios los recibirán en su próximo inicio de sesión.';
            header('Location: ' . URL_BASE . 'roles/index.php?id=' . $idRol);
            exit();
        }

        throw new RuntimeException('La operación solicitada no es válida.');
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error'] = $error->getMessage();
        $destino = URL_BASE . 'roles/index.php' . ($idRolSeleccionado > 0 ? '?id=' . $idRolSeleccionado : '');
        header('Location: ' . $destino);
        exit();
    }
}

$roles = $pdo->query("SELECT r.*, COUNT(DISTINCT u.id_usuario) AS total_usuarios, COUNT(DISTINCT rp.id_permiso) AS total_permisos FROM roles r LEFT JOIN usuarios u ON u.id_rol=r.id_rol LEFT JOIN rol_permisos rp ON rp.id_rol=r.id_rol GROUP BY r.id_rol ORDER BY FIELD(r.nombre,'Administrador','Director','Secretaría','Caja','Docente','Docente de Admisión','Consulta','Usuario'), r.nombre")->fetchAll(PDO::FETCH_ASSOC);

if ($idRolSeleccionado <= 0 && $roles !== []) {
    $idRolSeleccionado = (int)$roles[0]['id_rol'];
}

$rolSeleccionado = null;
foreach ($roles as $rolFila) {
    if ((int)$rolFila['id_rol'] === $idRolSeleccionado) {
        $rolSeleccionado = $rolFila;
        break;
    }
}

$permisos = $pdo->query("SELECT id_permiso,codigo,nombre,descripcion,SUBSTRING_INDEX(codigo,'.',1) AS modulo FROM permisos ORDER BY modulo,nombre")->fetchAll(PDO::FETCH_ASSOC);
$asignados = [];
if ($rolSeleccionado) {
    $stmt = $pdo->prepare('SELECT id_permiso FROM rol_permisos WHERE id_rol=?');
    $stmt->execute([$idRolSeleccionado]);
    $asignados = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}
$permisosPorModulo = [];
foreach ($permisos as $permiso) {
    $modulo = ucfirst((string)$permiso['modulo']);
    $permisosPorModulo[$modulo][] = $permiso;
}

$tituloPagina = 'Roles y permisos';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1"><i class="fa-solid fa-shield-halved"></i> Roles y permisos</h1>
        <p class="text-muted mb-0">Administre perfiles de acceso sin modificar el código del sistema.</p>
    </div>
    <button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#nuevoRol">
        <i class="fa-solid fa-plus"></i> Nuevo rol
    </button>
</div>

<div class="collapse mb-4" id="nuevoRol">
    <div class="card shadow-sm border-success">
        <div class="card-header bg-success text-white">Crear nuevo rol</div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <?= csrfCampo() ?>
                <input type="hidden" name="accion" value="guardar_rol">
                <div class="col-md-4"><label class="form-label">Nombre *</label><input class="form-control" name="nombre" maxlength="30" required></div>
                <div class="col-md-6"><label class="form-label">Descripción</label><input class="form-control" name="descripcion" maxlength="255"></div>
                <div class="col-md-2 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="estado" id="estadoNuevo" checked><label class="form-check-label" for="estadoNuevo">Activo</label></div></div>
                <div class="col-12"><button class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Guardar rol</button></div>
            </form>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-dark text-white">Roles registrados</div>
            <div class="list-group list-group-flush">
                <?php foreach ($roles as $rol): ?>
                    <a class="list-group-item list-group-item-action <?= (int)$rol['id_rol'] === $idRolSeleccionado ? 'active' : '' ?>" href="<?= URL_BASE ?>roles/index.php?id=<?= (int)$rol['id_rol'] ?>">
                        <div class="d-flex justify-content-between gap-2"><strong><?= htmlspecialchars((string)$rol['nombre'], ENT_QUOTES, 'UTF-8') ?></strong><span class="badge <?= (int)$rol['estado'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= (int)$rol['estado'] === 1 ? 'Activo' : 'Inactivo' ?></span></div>
                        <small><?= (int)$rol['total_usuarios'] ?> usuarios · <?= (int)$rol['total_permisos'] ?> permisos</small>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if ($rolSeleccionado): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">Datos del rol</div>
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <?= csrfCampo() ?>
                        <input type="hidden" name="accion" value="guardar_rol"><input type="hidden" name="id_rol" value="<?= (int)$rolSeleccionado['id_rol'] ?>">
                        <div class="col-md-5"><label class="form-label">Nombre *</label><input class="form-control" name="nombre" maxlength="30" required value="<?= htmlspecialchars((string)$rolSeleccionado['nombre'], ENT_QUOTES, 'UTF-8') ?>" <?= (string)$rolSeleccionado['nombre'] === 'Administrador' ? 'readonly' : '' ?>></div>
                        <div class="col-md-7"><label class="form-label">Descripción</label><input class="form-control" name="descripcion" maxlength="255" value="<?= htmlspecialchars((string)($rolSeleccionado['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="estado" id="estadoRol" <?= (int)$rolSeleccionado['estado'] === 1 ? 'checked' : '' ?> <?= (string)$rolSeleccionado['nombre'] === 'Administrador' ? 'disabled' : '' ?>><label class="form-check-label" for="estadoRol">Rol activo</label><?php if ((string)$rolSeleccionado['nombre'] === 'Administrador'): ?><input type="hidden" name="estado" value="1"><?php endif; ?></div></div>
                        <div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Actualizar datos</button></div>
                    </form>
                </div>
            </div>

            <form method="post" class="card shadow-sm">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center"><span>Permisos de <?= htmlspecialchars((string)$rolSeleccionado['nombre'], ENT_QUOTES, 'UTF-8') ?></span><span class="badge text-bg-light"><?= count($asignados) ?> asignados</span></div>
                <div class="card-body">
                    <?= csrfCampo() ?><input type="hidden" name="accion" value="guardar_permisos"><input type="hidden" name="id_rol" value="<?= (int)$rolSeleccionado['id_rol'] ?>">
                    <?php if ((string)$rolSeleccionado['nombre'] === 'Administrador'): ?><div class="alert alert-info">El Administrador conserva automáticamente todos los permisos.</div><?php endif; ?>
                    <div class="accordion" id="acordeonPermisos">
                        <?php $indice = 0; foreach ($permisosPorModulo as $modulo => $lista): $indice++; ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header"><button class="accordion-button <?= $indice > 1 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#permisoModulo<?= $indice ?>"><?= htmlspecialchars($modulo, ENT_QUOTES, 'UTF-8') ?> <span class="badge text-bg-secondary ms-2"><?= count($lista) ?></span></button></h2>
                                <div id="permisoModulo<?= $indice ?>" class="accordion-collapse collapse <?= $indice === 1 ? 'show' : '' ?>" data-bs-parent="#acordeonPermisos"><div class="accordion-body row g-2">
                                    <?php foreach ($lista as $permiso): $idPermiso=(int)$permiso['id_permiso']; ?>
                                        <div class="col-md-6"><div class="form-check border rounded p-3 ps-5 h-100"><input class="form-check-input" type="checkbox" name="permisos[]" value="<?= $idPermiso ?>" id="permiso<?= $idPermiso ?>" <?= in_array($idPermiso, $asignados, true) ? 'checked' : '' ?> <?= (string)$rolSeleccionado['nombre'] === 'Administrador' ? 'disabled' : '' ?>><label class="form-check-label" for="permiso<?= $idPermiso ?>"><strong><?= htmlspecialchars((string)$permiso['nombre'], ENT_QUOTES, 'UTF-8') ?></strong><small class="d-block text-muted"><?= htmlspecialchars((string)$permiso['codigo'], ENT_QUOTES, 'UTF-8') ?></small></label></div></div>
                                    <?php endforeach; ?>
                                </div></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card-footer"><button class="btn btn-dark" <?= (string)$rolSeleccionado['nombre'] === 'Administrador' ? 'disabled' : '' ?>><i class="fa-solid fa-key"></i> Guardar permisos</button></div>
            </form>
        <?php else: ?><div class="alert alert-warning">No hay roles registrados.</div><?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
