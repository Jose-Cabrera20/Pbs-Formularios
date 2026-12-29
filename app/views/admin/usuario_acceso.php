<?php
/*
 * Datos de acceso para entregar a la persona. Se muestran una sola vez.
 * Variables: $acceso (nombre, usuario, contrasena, nueva), $rol, $pagina
 */
?>
<main class="pbs-container panel-auth">

    <div class="panel-card auth-card acceso-card">

        <div class="auth-icon" aria-hidden="true">
            <i data-lucide="check"></i>
        </div>

        <h1 class="auth-title"><?= $acceso['nueva'] ? e($acceso['nombre']) . ' ya puede entrar' : 'Contraseña nueva para ' . e($acceso['nombre']) ?></h1>
        <p class="auth-text">Rol: <?= e($rol) ?>. Entrégale estos datos de acceso.</p>

        <dl class="acceso-datos" id="datosAcceso">
            <div><dt>Página</dt><dd><?= e($pagina) ?></dd></div>
            <div><dt>Usuario</dt><dd><?= e($acceso['usuario']) ?></dd></div>
            <div><dt>Contraseña temporal</dt><dd class="clave-temporal"><?= e($acceso['contrasena']) ?></dd></div>
        </dl>

        <button type="button" class="btn btn-pbs w-100" id="copiarAcceso">
            <i data-lucide="copy"></i>
            <span aria-live="polite">Copiar datos de acceso</span>
        </button>

        <div class="alert alert-warning panel-alert mt-3" role="status">
            <i data-lucide="info"></i>
            <span>La contraseña no se vuelve a mostrar. Si se pierde, puedes generar otra desde “Editar”.</span>
        </div>

        <div class="acceso-enlaces">
            <a href="admin.php?accion=usuario_nuevo">Crear otro usuario</a>
            <a href="admin.php?accion=usuarios">Volver a usuarios</a>
        </div>

    </div>

</main>
