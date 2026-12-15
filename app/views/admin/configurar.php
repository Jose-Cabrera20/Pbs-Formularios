<?php
/*
 * Crear el primer administrador del panel.
 * Solo aparece si todavía no existe ninguno.
 * Variables: $errores, $datos, $minimo
 */

$invalido = fn(string $campo): string => isset($errores[$campo]) ? ' is-invalid' : '';

$mensaje = fn(string $campo): string => isset($errores[$campo])
    ? '<div class="invalid-feedback">' . e($errores[$campo]) . '</div>'
    : '';
?>
<main class="pbs-container panel-auth">

    <div class="panel-card auth-card">

        <div class="auth-icon" aria-hidden="true">
            <i data-lucide="user-plus"></i>
        </div>

        <h1 class="auth-title">Crear administrador</h1>
        <p class="auth-text">
            Todavía no hay ninguna cuenta para el panel. Crea la tuya: esta pantalla
            desaparece en cuanto exista un administrador.
        </p>

        <?php if (isset($errores['general'])): ?>
            <div class="alert alert-danger panel-alert" role="alert">
                <i data-lucide="circle-alert"></i>
                <span><?= e($errores['general']) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="admin.php?accion=configurar" novalidate>

            <?= csrf_campo() ?>

            <div class="mb-3">
                <label for="nombre" class="form-label">Tu nombre</label>
                <input type="text" class="form-control<?= $invalido('nombre') ?>" id="nombre" name="nombre"
                       value="<?= e($datos['nombre']) ?>" maxlength="100" autocomplete="name" required>
                <?= $mensaje('nombre') ?>
            </div>

            <div class="mb-3">
                <label for="usuario" class="form-label">Usuario</label>
                <input type="text" class="form-control<?= $invalido('usuario') ?>" id="usuario" name="usuario"
                       value="<?= e($datos['usuario']) ?>" maxlength="50"
                       autocomplete="username" autocapitalize="none" required>
                <?= $mensaje('usuario') ?>
            </div>

            <div class="mb-3">
                <label for="contrasena" class="form-label">Contraseña</label>
                <input type="password" class="form-control<?= $invalido('contrasena') ?>" id="contrasena" name="contrasena"
                       maxlength="72" autocomplete="new-password" required>
                <?= $mensaje('contrasena') ?>
                <div class="form-text">Mínimo <?= (int) $minimo ?> caracteres.</div>
            </div>

            <div class="mb-4">
                <label for="confirmacion" class="form-label">Repite la contraseña</label>
                <input type="password" class="form-control<?= $invalido('confirmacion') ?>" id="confirmacion" name="confirmacion"
                       maxlength="72" autocomplete="new-password" required>
                <?= $mensaje('confirmacion') ?>
            </div>

            <button type="submit" class="btn btn-pbs w-100">
                <i data-lucide="check"></i>
                Crear administrador
            </button>

        </form>

    </div>

</main>
