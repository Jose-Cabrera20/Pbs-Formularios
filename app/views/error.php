<?php
/*
 * Página de error cuando la base de datos no está disponible.
 * Variables: $detalle (solo en modo desarrollo; null en producción)
 */
?>
<main class="pbs-container pb-5">

    <div class="row justify-content-center">

        <div class="col-lg-7">

            <div class="form-panel text-center error-panel">

                <div class="success-icon" aria-hidden="true">
                    <i data-lucide="server-crash"></i>
                </div>

                <h1 class="confirmation-title">Servicio no disponible</h1>

                <p class="confirmation-text">
                    En este momento no podemos procesar tu solicitud.
                    Por favor, inténtalo de nuevo en unos minutos.
                </p>

                <?php if (!empty($detalle)): ?>
                    <div class="alert alert-warning form-alert text-start" role="status">
                        <i data-lucide="wrench"></i>
                        <div>
                            <strong>Detalle técnico (solo visible en desarrollo):</strong><br>
                            <?= e($detalle) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <a href="index.php" class="btn btn-pbs">Volver al inicio</a>

            </div>

        </div>

    </div>

</main>
