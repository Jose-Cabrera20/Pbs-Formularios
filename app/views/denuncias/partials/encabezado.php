<?php
/*
 * Título del canal, barra de progreso y aviso móvil.
 * Se usa en las tres pantallas. Requiere la variable $paso (1, 2 o 3).
 */

$pasos = [
    1 => 'Datos de la denuncia',
    2 => 'Revisión',
    3 => 'Confirmación',
];
?>
<!-- TÍTULO PRINCIPAL -->
<section class="channel-heading">

    <div class="channel-icon">
        <i data-lucide="megaphone"></i>
    </div>

    <div class="channel-title">
        <h1>Canal de Denuncias</h1>

        <p>
            Reporta de forma segura y confidencial cualquier
            situación que afecte la ética, la integridad
            o el cumplimiento en PBS Honduras.
        </p>
    </div>

</section>


<!-- BARRA DE PROGRESO -->
<section class="steps-container" aria-label="Progreso">

    <?php foreach ($pasos as $numero => $nombre): ?>

        <?php
        $clase = $numero < $paso ? ' completed' : ($numero === $paso ? ' active' : '');
        ?>

        <div class="step<?= $clase ?>"<?= $numero === $paso ? ' aria-current="step"' : '' ?>>

            <div class="step-circle">
                <?php if ($numero < $paso): ?>
                    <i data-lucide="check"></i>
                    <span class="visually-hidden">Completado:</span>
                <?php else: ?>
                    <?= $numero ?>
                <?php endif; ?>
            </div>

            <span><?= e($nombre) ?></span>

        </div>

    <?php endforeach; ?>

</section>


<!-- AVISO DE SEGURIDAD PARA CELULARES Y TABLETS -->
<div class="mobile-security d-lg-none">

    <i data-lucide="shield-check"></i>

    <div>

        <h2>Tu seguridad es nuestra prioridad</h2>

        <p>
            Protegemos tu identidad y la información que compartes mediante medidas de seguridad que resguardan la confidencialidad de tu denuncia durante todo el proceso.
        </p>

    </div>

</div>
