<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: pagos/registrar.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/permisos.php";

administradorDocente();

$pdo = Conexion::obtener();

$dni = trim($_GET["dni"] ?? "");

$postulante = null;

if ($dni !== "") {

    try {

        $stmt = $pdo->prepare(
            "SELECT
                p.id_postulante,
                p.dni,
                p.apellido_paterno,
                p.apellido_materno,
                p.nombres,
                c.codigo AS codigo_carrera,
                c.nombre AS carrera
             FROM postulantes p
             INNER JOIN carreras c
                ON c.id_carrera = p.id_carrera
             WHERE p.dni = ?
             LIMIT 1"
        );

        $stmt->execute([
            $dni
        ]);

        $postulante = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $error) {

        error_log(
            "Buscar postulante para pago: "
            .
            $error->getMessage()
        );
    }
}

$tituloPagina = "Registrar Pago";
require __DIR__ . "/../includes/header.php";

require_once __DIR__ . '/../config/csrf.php';
?>

<div class="container py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

        <div class="d-flex flex-wrap gap-2">

            <a
                href="<?= URL_BASE ?>pagos/estado.php"
                class="btn btn-outline-secondary"
            >
                ← Estado de pagos
            </a>

        </div>

    </div>

    <div class="card shadow-sm">

        <div class="card-header bg-primary text-white">

            <h4 class="mb-0">
                Registrar pago
            </h4>

        </div>

        <div class="card-body">

            <form
                method="GET"
                class="row g-3 mb-4"
            >

                <div class="col-md-8">

                    <label class="form-label">
                        Buscar por DNI
                    </label>

                    <input
                        type="text"
                        name="dni"
                        class="form-control"
                        maxlength="8"
                        pattern="[0-9]{8}"
                        value="<?= htmlspecialchars($dni) ?>"
                        required
                    >

                </div>

                <div class="col-md-4 d-flex align-items-end">

                    <button
                        type="submit"
                        class="btn btn-info text-white w-100"
                    >
                        Buscar postulante
                    </button>

                </div>

            </form>

            <?php if ($dni !== "" && !$postulante): ?>

                <div class="alert alert-warning">
                    No se encontró un postulante con ese DNI.
                </div>

            <?php endif; ?>

            <?php if ($postulante): ?>

                <div class="alert alert-light border">

                    <strong>
                        <?= htmlspecialchars(
                            trim(
                                $postulante["apellido_paterno"]
                                .
                                " "
                                .
                                $postulante["apellido_materno"]
                                .
                                ", "
                                .
                                $postulante["nombres"]
                            )
                        ) ?>
                    </strong>

                    <br>

                    DNI:
                    <?= htmlspecialchars($postulante["dni"]) ?>

                    <br>

                    Carrera:
                    <?= htmlspecialchars(
                        $postulante["codigo_carrera"]
                        .
                        " - "
                        .
                        $postulante["carrera"]
                    ) ?>

                </div>

                <form
                    action="<?= URL_BASE ?>pagos/guardar.php"
                    method="POST"
                    class="row g-3"
                >

                    <input
                        type="hidden"
                        name="id_postulante"
                        value="<?= (int) $postulante["id_postulante"] ?>"
                    >

                    <div class="col-md-4">

                        <label class="form-label">
                            Monto
                        </label>

                        <input
                            type="number"
                            name="monto"
                            class="form-control"
                            min="0.01"
                            step="0.01"
                            value="50.00"
                            required
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Método de pago
                        </label>

                        <select
                            name="metodo_pago"
                            class="form-select"
                            required
                        >

                            <option value="EFECTIVO">Efectivo</option>
                            <option value="TRANSFERENCIA">Transferencia</option>
                            <option value="DEPOSITO">Depósito</option>
                            <option value="YAPE">Yape</option>
                            <option value="PLIN">Plin</option>

                        </select>

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Número de operación
                        </label>

                        <input
                            type="text"
                            name="numero_operacion"
                            class="form-control"
                            maxlength="100"
                        >

                    </div>

                    <div class="col-12">

                        <label class="form-label">
                            Observación
                        </label>

                        <textarea
                            name="observacion"
                            class="form-control"
                            rows="3"
                            maxlength="500"
                        ></textarea>

                    </div>

                    <div class="col-12 d-flex gap-2 justify-content-end">

                        <a
                            href="<?= URL_BASE ?>pagos/estado.php"
                            class="btn btn-secondary"
                        >
                            Cancelar
                        </a>

                        <button
                            type="submit"
                            class="btn btn-success"
                        >
                            Guardar pago
                        </button>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php require __DIR__ . "/../includes/footer.php"; ?>
