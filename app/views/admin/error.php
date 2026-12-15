<?php
/*
 * Error del panel (base de datos caída, denuncia o archivo inexistente).
 * Variables: $mensaje, $detalle (solo en modo desarrollo)
 */
?>
<main class="pbs-container panel-auth">

    <div class="panel-card auth-card text-center">

        <div class="auth-icon" aria-hidden="true">
            <i data-lucide="circle-alert"></i>
        </div>

        <h1 class="auth-title"><?= e($titulo) ?></h1>
        <p class="auth-text"><?= e($mensaje) ?></p>

        <?php if (!empty($detalle)): ?>
            <div class="alert alert-warning panel-alert text-start" role="status">
                <i data-lucide="wrench"></i>
                <span><strong>Detalle técnico (solo en desarrollo):</strong> <?= e($detalle) ?></span>
            </div>
        <?php endif; ?>

        <a href="admin.php" class="btn btn-pbs">
            <i data-lucide="arrow-left"></i>
            Volver al listado
        </a>

    </div>

</main>
