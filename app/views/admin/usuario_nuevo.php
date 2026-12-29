<?php
/*
 * Crear una cuenta del panel (solo superadmin).
 * Variables: $datos, $errores, $temporales
 */

$invalido = fn(string $campo): string => isset($errores[$campo]) ? ' is-invalid' : '';

$mensaje = fn(string $campo): string => isset($errores[$campo])
    ? '<div class="invalid-feedback">' . e($errores[$campo]) . '</div>'
    : '';
?>
<main class="pbs-container panel-main panel-estrecho">

    <a href="admin.php?accion=usuarios" class="back-link">
        <i data-lucide="arrow-left"></i>
        Volver a usuarios
    </a>

    <div class="panel-heading">
        <div>
            <h1>Nuevo usuario</h1>
            <p>Completa los tres pasos. Podrás cambiar el rol más adelante.</p>
        </div>
    </div>

    <?php if (isset($errores['general'])): ?>
        <div class="alert alert-danger panel-alert" role="alert">
            <i data-lucide="circle-alert"></i>
            <span><?= e($errores['general']) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="admin.php?accion=usuario_nuevo" class="panel-card pasos" id="formUsuario" novalidate>

        <?= csrf_campo() ?>

        <section>

            <h2 class="detail-title">1. ¿Quién es?</h2>

            <div class="row g-3">

                <div class="col-md-6">
                    <label for="nombre" class="form-label">Nombre completo</label>
                    <input type="text" class="form-control<?= $invalido('nombre') ?>" id="nombre" name="nombre"
                           value="<?= e($datos['nombre']) ?>" maxlength="100" autocomplete="off" required>
                    <?= $mensaje('nombre') ?>
                </div>

                <div class="col-md-6">
                    <label for="usuario" class="form-label">Usuario para entrar</label>
                    <input type="text" class="form-control<?= $invalido('usuario') ?>" id="usuario" name="usuario"
                           value="<?= e($datos['usuario']) ?>" maxlength="50"
                           autocomplete="off" autocapitalize="none" spellcheck="false" required
                           aria-describedby="ayudaUsuario">
                    <?= $mensaje('usuario') ?>
                    <div class="form-text" id="ayudaUsuario">Se sugiere solo a partir del nombre. Puedes cambiarlo.</div>
                </div>

            </div>

        </section>

        <fieldset>

            <legend class="detail-title">2. ¿Qué podrá hacer?</legend>

            <div class="row g-3">

                <?php foreach (['admin' => ['Administrador', true], 'lectura' => ['Solo lectura', false]] as $clave => [$nombre, $gestiona]): ?>

                    <div class="col-md-6">

                        <label class="rol-opcion">

                            <span class="rol-opcion-titulo">
                                <input type="radio" class="form-check-input" name="rol" value="<?= e($clave) ?>"
                                       <?= $datos['rol'] === $clave ? 'checked' : '' ?> required>
                                <?= e($nombre) ?>
                            </span>

                            <span class="rol-permiso"><i data-lucide="check" aria-label="Sí"></i> Ver denuncias y evidencias</span>
                            <span class="rol-permiso<?= $gestiona ? '' : ' no' ?>"><i data-lucide="<?= $gestiona ? 'check' : 'x' ?>" aria-label="<?= $gestiona ? 'Sí' : 'No' ?>"></i> Cambiar el estado y comentar</span>
                            <span class="rol-permiso no"><i data-lucide="x" aria-label="No"></i> Crear usuarios</span>

                        </label>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if (isset($errores['rol'])): ?>
                <div class="text-danger small mt-2" role="alert"><?= e($errores['rol']) ?></div>
            <?php endif; ?>

        </fieldset>

        <section>

            <h2 class="detail-title mb-1">3. Contraseña temporal</h2>
            <p class="text-muted">El sistema la crea por ti. La persona pondrá la suya la primera vez que entre.</p>

            <div class="temporal">
                <input type="text" class="form-control clave-temporal" id="contrasena" name="contrasena"
                       value="<?= e($temporales[0]) ?>" readonly aria-label="Contraseña temporal"
                       data-otras="<?= e(json_encode($temporales)) ?>">
                <button type="button" class="btn btn-outline-pbs" id="otraContrasena">
                    <i data-lucide="refresh-cw"></i>
                    Generar otra
                </button>
            </div>
            <?php if (isset($errores['contrasena'])): ?>
                <div class="text-danger small mt-2" role="alert"><?= e($errores['contrasena']) ?></div>
            <?php endif; ?>

        </section>

        <div class="pasos-acciones">
            <a href="admin.php?accion=usuarios" class="btn btn-outline-pbs">Cancelar</a>
            <button type="submit" class="btn btn-pbs">Crear usuario</button>
        </div>

    </form>

</main>
