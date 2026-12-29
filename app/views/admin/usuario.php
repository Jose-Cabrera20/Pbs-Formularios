<?php
/*
 * Editar una cuenta del panel (solo superadmin).
 * Variables: $cuenta (guardada), $datos (escritos), $errores, $aviso, $historial
 */

$activa = (int) $cuenta['activo'] === 1;
$id     = (int) $cuenta['id'];

$invalido = fn(string $campo): string => isset($errores[$campo]) ? ' is-invalid' : '';

$mensaje = fn(string $campo): string => isset($errores[$campo])
    ? '<div class="invalid-feedback">' . e($errores[$campo]) . '</div>'
    : '';
?>
<main class="pbs-container panel-main panel-medio">

    <a href="admin.php?accion=usuarios" class="back-link">
        <i data-lucide="arrow-left"></i>
        Volver a usuarios
    </a>

    <div class="panel-heading">
        <div>
            <h1><?= e($cuenta['nombre']) ?></h1>
            <p>
                Usuario: <?= e($cuenta['usuario']) ?>.
                <?= $cuenta['ultimo_acceso'] ? 'Último acceso: ' . e(fecha_hora($cuenta['ultimo_acceso'])) : 'Todavía no ha entrado.' ?>
                <?php if (!$activa): ?><span class="cuenta-inactiva">Cuenta desactivada</span><?php endif; ?>
            </p>
        </div>
    </div>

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

    <div class="row g-4 align-items-start">

        <div class="col-lg-8">

            <section class="panel-card detail-card">

                <h2 class="detail-title">Datos y rol</h2>

                <form method="post" action="admin.php?accion=usuario&amp;id=<?= $id ?>" novalidate>

                    <?= csrf_campo() ?>

                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre completo</label>
                        <input type="text" class="form-control<?= $invalido('nombre') ?>" id="nombre" name="nombre"
                               value="<?= e($datos['nombre']) ?>" maxlength="100" autocomplete="off" required>
                        <?= $mensaje('nombre') ?>
                    </div>

                    <fieldset class="mb-4">

                        <legend class="form-label">Rol</legend>

                        <div class="row g-3">

                            <?php foreach (['admin' => ['Administrador', 'Todo, menos crear usuarios'], 'lectura' => ['Solo lectura', 'Consulta, no cambia nada']] as $clave => [$nombre, $texto]): ?>
                                <div class="col-md-6">
                                    <label class="rol-opcion">
                                        <span class="rol-opcion-titulo">
                                            <input type="radio" class="form-check-input" name="rol" value="<?= e($clave) ?>"
                                                   <?= $datos['rol'] === $clave ? 'checked' : '' ?>>
                                            <?= e($nombre) ?>
                                        </span>
                                        <span class="stat-label"><?= e($texto) ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>

                        </div>

                        <?php if (isset($errores['rol'])): ?>
                            <div class="text-danger small mt-2" role="alert"><?= e($errores['rol']) ?></div>
                        <?php endif; ?>

                    </fieldset>

                    <button type="submit" class="btn btn-pbs">Guardar cambios</button>

                </form>

            </section>

            <section class="panel-card detail-card">

                <h2 class="detail-title">
                    <i data-lucide="history"></i>
                    Historial de la cuenta
                </h2>

                <?php if (!$historial): ?>

                    <p class="text-muted mb-0">Esta cuenta no tiene cambios registrados.</p>

                <?php else: ?>

                    <ol class="timeline">

                        <?php foreach ($historial as $cambio): ?>
                            <li class="timeline-item">
                                <span class="timeline-dot estado-recibida" aria-hidden="true">
                                    <i data-lucide="user-round"></i>
                                </span>
                                <div class="timeline-body">
                                    <div class="timeline-title"><?= e($cambio['detalle']) ?></div>
                                    <div class="timeline-meta"><?= e(fecha_hora($cambio['creado_en'])) ?> · <?= e($cambio['autor_nombre']) ?></div>
                                </div>
                            </li>
                        <?php endforeach; ?>

                    </ol>

                <?php endif; ?>

            </section>

        </div>

        <div class="col-lg-4">

            <section class="panel-card detail-card">

                <h2 class="detail-title mb-1">¿Olvidó su contraseña?</h2>
                <p class="text-muted">Se crea una temporal nueva y la anterior deja de funcionar.</p>

                <form method="post" action="admin.php?accion=usuario_temporal&amp;id=<?= $id ?>"
                      data-confirmar="¿Generar una contraseña nueva para <?= e($cuenta['nombre']) ?>? La actual dejará de funcionar.">
                    <?= csrf_campo() ?>
                    <button type="submit" class="btn btn-outline-pbs w-100">Generar contraseña nueva</button>
                </form>

            </section>

            <section class="panel-card detail-card">

                <h2 class="detail-title mb-1"><?= $activa ? 'Desactivar la cuenta' : 'Activar la cuenta' ?></h2>
                <p class="text-muted">
                    <?= $activa
                        ? 'Deja de poder entrar de inmediato. Su historial se conserva y puedes activarla otra vez.'
                        : 'Podrá volver a entrar con el rol y la contraseña que ya tenía.' ?>
                </p>

                <form method="post" action="admin.php?accion=usuario_activo&amp;id=<?= $id ?>"
                      <?php if ($activa): ?>data-confirmar="¿Desactivar la cuenta de <?= e($cuenta['nombre']) ?>?"<?php endif; ?>>
                    <?= csrf_campo() ?>
                    <input type="hidden" name="activo" value="<?= $activa ? '0' : '1' ?>">
                    <button type="submit" class="btn w-100 <?= $activa ? 'btn-outline-danger btn-desactivar' : 'btn-outline-pbs' ?>">
                        <?= $activa ? 'Desactivar cuenta' : 'Activar cuenta' ?>
                    </button>
                </form>

            </section>

        </div>

    </div>

</main>
