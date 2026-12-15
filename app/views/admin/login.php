<?php
/*
 * Inicio de sesión del panel.
 * Variables: $error, $aviso, $usuarioEscrito
 */
?>
<main class="pbs-container panel-auth">

    <div class="panel-card auth-card">

        <div class="auth-icon" aria-hidden="true">
            <i data-lucide="lock-keyhole"></i>
        </div>

        <h1 class="auth-title">Iniciar sesión</h1>
        <p class="auth-text">Acceso exclusivo para el personal autorizado de PBS Honduras.</p>

        <?php if ($aviso): ?>
            <div class="alert alert-info panel-alert" role="status">
                <i data-lucide="info"></i>
                <span><?= e($aviso) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger panel-alert" role="alert">
                <i data-lucide="circle-alert"></i>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="admin.php?accion=entrar" novalidate>

            <?= csrf_campo() ?>

            <div class="mb-3">
                <label for="usuario" class="form-label">Usuario</label>
                <input type="text" class="form-control" id="usuario" name="usuario"
                       value="<?= e($usuarioEscrito) ?>" maxlength="50"
                       autocomplete="username" autocapitalize="none" required autofocus>
            </div>

            <div class="mb-4">
                <label for="contrasena" class="form-label">Contraseña</label>
                <input type="password" class="form-control" id="contrasena" name="contrasena"
                       maxlength="72" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-pbs w-100">
                <i data-lucide="log-in"></i>
                Entrar
            </button>

        </form>

    </div>

</main>
