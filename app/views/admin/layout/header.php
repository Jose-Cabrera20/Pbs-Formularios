<?php
/*
 * Encabezado del panel de administración.
 * Variables: $titulo, $usuario (null si no hay sesión), $seccion (opcional)
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">

    <title><?= e($titulo ?? 'Panel') ?> | Panel de denuncias | PBS Honduras</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet"
          href="assets/css/global.css?v=<?= filemtime(__DIR__ . '/../../../../public/assets/css/global.css') ?>">

    <link rel="stylesheet"
          href="assets/css/panel.css?v=<?= filemtime(__DIR__ . '/../../../../public/assets/css/panel.css') ?>">
</head>

<body class="panel-body">

    <header class="pbs-header">

        <nav class="navbar navbar-expand-md">

            <div class="container-fluid pbs-container">

                <a class="navbar-brand pbs-brand" href="admin.php">
                    <img src="assets/img/logo-pbs.png" alt="PBS" class="pbs-logo">
                    <span class="brand-divider"></span>
                    <span class="brand-name">Panel de denuncias</span>
                </a>

                <?php if ($usuario && !$usuario['debe_cambiar']): ?>

                    <button class="navbar-toggler" type="button"
                            data-bs-toggle="collapse" data-bs-target="#navbarPanel"
                            aria-controls="navbarPanel" aria-expanded="false" aria-label="Abrir menú">
                        <i data-lucide="menu"></i>
                    </button>

                    <div class="collapse navbar-collapse" id="navbarPanel">

                        <ul class="navbar-nav ms-auto align-items-md-center">

                            <li class="nav-item">
                                <a class="nav-link" href="admin.php">
                                    <i data-lucide="list"></i>
                                    Denuncias
                                </a>
                            </li>

                            <?php if ($usuario['rol'] === 'superadmin'): ?>
                                <li class="nav-item">
                                    <a class="nav-link<?= ($seccion ?? '') === 'usuarios' ? ' active" aria-current="page' : '' ?>" href="admin.php?accion=usuarios">
                                        <i data-lucide="users"></i>
                                        Usuarios
                                    </a>
                                </li>
                            <?php endif; ?>

                            <li class="nav-item">
                                <a class="nav-link" href="admin.php?accion=contrasena" title="Cambiar mi contraseña">
                                    <i data-lucide="circle-user"></i>
                                    <?= e($usuario['nombre']) ?>
                                </a>
                            </li>

                            <li class="nav-item">
                                <form method="post" action="admin.php?accion=salir" class="m-0">
                                    <?= csrf_campo() ?>
                                    <button type="submit" class="nav-link">
                                        <i data-lucide="log-out"></i>
                                        Cerrar sesión
                                    </button>
                                </form>
                            </li>

                        </ul>

                    </div>

                <?php endif; ?>

            </div>

        </nav>

    </header>
