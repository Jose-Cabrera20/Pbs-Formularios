<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($titulo ?? 'Formularios') ?> | PBS Honduras</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Calendario en español (flatpickr) -->
    <link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css"
          rel="stylesheet">

   <!-- Estilos globales -->
<link rel="stylesheet"
      href="assets/css/global.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">

    <!-- Estilos del canal de denuncias -->
<link rel="stylesheet"
      href="assets/css/denuncias.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/denuncias.css') ?>">
</head>

<body>

    <header class="pbs-header">

        <nav class="navbar navbar-expand-lg">

            <div class="container-fluid pbs-container">

                <a class="navbar-brand pbs-brand" href="index.php">

                    <img src="assets/img/logo-pbs.png"
                         alt="PBS"
                         class="pbs-logo">

                    <span class="brand-divider"></span>

                    <span class="brand-name">
                        PBS Honduras
                    </span>

                </a>

                <button class="navbar-toggler"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#navbarPBS"
                        aria-controls="navbarPBS"
                        aria-expanded="false"
                        aria-label="Abrir menú">

                    <i data-lucide="menu"></i>

                </button>

                <div class="collapse navbar-collapse"
                     id="navbarPBS">

                    <ul class="navbar-nav ms-auto">

                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i data-lucide="house"></i>
                                Inicio
                            </a>
                        </li>

                        <li class="nav-item">
                            <button type="button" class="nav-link" disabled>
                                <i data-lucide="info"></i>
                                Sobre el canal
                            </button>
                        </li>

                        <li class="nav-item">
                            <button type="button" class="nav-link" disabled>
                                <i data-lucide="circle-help"></i>
                                Preguntas frecuentes
                            </button>
                        </li>

                        <li class="nav-item">
                            <button type="button" class="nav-link"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalContacto">
                                <i data-lucide="mail"></i>
                                Contacto
                            </button>
                        </li>

                    </ul>

                </div>

            </div>

        </nav>

    </header>
