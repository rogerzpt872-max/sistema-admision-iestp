</main>

<footer class="bg-dark text-white text-center py-3 mt-auto">

    <div class="container-fluid">

        <p class="mb-1">

            <strong>
                <?= htmlspecialchars(NOMBRE_SISTEMA) ?>
            </strong>

        </p>

        <small>

            <?= htmlspecialchars(INSTITUCION) ?>

            · Versión <?= htmlspecialchars(VERSION) ?>

            · © <?= date("Y") ?>

        </small>

    </div>

</footer>

<!-- jQuery -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Bootstrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables -->

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<!-- SweetAlert2 -->

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- JavaScript del sistema -->

<script src="<?= URL_BASE ?>assets/js/app.js"></script>

</body>

</html>