<?php
/*
 * Cambiar la contraseña propia.
 * Variables: $obligatorio (true si entró con una temporal), $usuario,
 *            $minimo, $errores, $aviso
 */

$invalido = fn(string $campo): string => isset($errores[$campo]) ? ' is-invalid' : '';

$mensaje = fn(string $campo): string => isset($errores[$campo])
    ? '<div class="invalid-feedback">' . e($errores[$campo]) . '</div>'
    : '';
?>
<main class="pbs-container panel-auth">

    <div class="panel-card auth-card">

        <div class="auth-icon" aria-hidden="true">
            <i data-lucide="key-round"></i>
        </div>

        <h1 class="auth-title"><?= $obligatorio ? 'Crea tu contraseña' : 'Cambiar contraseña' ?></h1>
        <p class="auth-text">
            <?= $obligatorio
                ? 'Hola, ' . e($usuario['nombre']) . '. Entraste con una contraseña temporal: elige una que solo tú conozcas para continuar.'
                : 'Se cerrará tu sesión en los demás dispositivos.' ?>
        </p>

        <?php if ($aviso): ?>
            <div class="alert alert-success panel-alert" role="status">
                <i data-lucide="circle-check"></i>
                <span><?= e($aviso) ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($errores['general'])): ?>
            <div class="alert alert-danger panel-alert" role="alert">
                <i data-lucide="circle-alert"></i>
                <span><?= e($errores['general']) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="admin.php?accion=contrasena" novalidate>

            <?= csrf_campo() ?>

            <?php if (!$obligatorio): ?>
                <div class="mb-3">
                    <label for="actual" class="form-label">Contraseña actual</label>
                    <input type="password" class="form-control<?= $invalido('actual') ?>" id="actual" name="actual"
                           maxlength="72" autocomplete="current-password" required>
                    <?= $mensaje('actual') ?>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label for="contrasena" class="form-label">Contraseña nueva</label>
                <input type="password" class="form-control<?= $invalido('contrasena') ?>" id="contrasena" name="contrasena"
                       maxlength="72" autocomplete="new-password" required aria-describedby="ayudaContrasena">
                <?= $mensaje('contrasena') ?>
                <div class="form-text" id="ayudaContrasena">Mínimo <?= (int) $minimo ?> caracteres.</div>
            </div>

            <div class="mb-4">
                <label for="confirmacion" class="form-label">Repite la contraseña nueva</label>
                <input type="password" class="form-control<?= $invalido('confirmacion') ?>" id="confirmacion" name="confirmacion"
                       maxlength="72" autocomplete="new-password" required>
                <?= $mensaje('confirmacion') ?>
            </div>

            <button type="submit" class="btn btn-pbs w-100">
                <i data-lucide="check"></i>
                <?= $obligatorio ? 'Guardar y continuar' : 'Guardar contraseña' ?>
            </button>

        </form>

        <?php if ($obligatorio): ?>
            <form method="post" action="admin.php?accion=salir" class="text-center mt-3">
                <?= csrf_campo() ?>
                <button type="submit" class="btn btn-link btn-sm">Cerrar sesión</button>
            </form>
        <?php endif; ?>

    </div>

</main>
