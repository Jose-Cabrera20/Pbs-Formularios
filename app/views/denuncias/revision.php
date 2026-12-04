<?php
/*
 * Pantalla 2: Revisión antes de enviar.
 * Variables: $datos, $adjuntos, $nombreModo, $nombreCategoria, $aviso
 */

$paso = 2;

// Filas del resumen: icono, etiqueta, valor y campo al que lleva "Editar"
$filas = [
    ['shield', 'Modo de identificación', $nombreModo, 'identificacion'],
];

if ($datos['identificacion'] !== 'anonima') {
    $filas[] = ['user-round', 'Nombre completo', $datos['nombre'] . ' ' . $datos['apellidos'], 'nombre'];
    $filas[] = ['mail', 'Correo electrónico', $datos['correo'], 'correo'];
    $filas[] = ['phone', 'Teléfono', $datos['telefono'], 'telefono'];
}

$filas[] = ['folder', 'Categoría', $nombreCategoria, 'categoria'];
$filas[] = ['tag', 'Tipo', $datos['tipo'], 'tipo'];
$filas[] = ['calendar', 'Fecha del incidente', fecha_corta($datos['fecha']) ?: 'No indicada', 'fecha'];
$filas[] = ['map-pin', 'Lugar', $datos['lugar'], 'lugar'];
$filas[] = ['users', 'Persona a denunciar', $datos['persona'], 'persona'];
?>
<main class="pbs-container pb-5">

    <?php require __DIR__ . '/partials/encabezado.php'; ?>

    <div class="row g-4 align-items-start">

        <!-- COLUMNA DE REVISIÓN -->
        <div class="col-lg-8">

            <div class="form-panel">

                <div class="review-heading">
                    <h2 class="section-title mb-1">Revisa tu denuncia antes de enviarla</h2>
                    <p>Verifica que la información sea correcta. Puedes editar cualquier sección.</p>
                </div>

                <?php if ($aviso): ?>
                    <div class="alert alert-warning form-alert" role="status">
                        <i data-lucide="info"></i>
                        <div><?= e($aviso) ?></div>
                    </div>
                <?php endif; ?>

                <ul class="review-list">

                    <?php foreach ($filas as [$icono, $etiqueta, $texto, $campo]): ?>

                        <li class="review-item">

                            <div class="review-icon"><i data-lucide="<?= e($icono) ?>"></i></div>

                            <div class="review-content">
                                <span class="review-label"><?= e($etiqueta) ?></span>
                                <span class="review-value"><?= e($texto) ?></span>
                            </div>

                            <a class="btn btn-pbs-outline btn-sm" href="index.php?accion=editar#<?= e($campo) ?>">
                                <i data-lucide="pencil"></i>
                                Editar
                            </a>

                        </li>

                    <?php endforeach; ?>

                    <!-- DESCRIPCIÓN -->
                    <li class="review-item">

                        <div class="review-icon"><i data-lucide="file-text"></i></div>

                        <div class="review-content">
                            <span class="review-label">Descripción de la denuncia</span>
                            <span class="review-value review-text"><?= nl2br(e($datos['descripcion'])) ?></span>
                        </div>

                        <a class="btn btn-pbs-outline btn-sm" href="index.php?accion=editar#descripcion">
                            <i data-lucide="pencil"></i>
                            Editar
                        </a>

                    </li>

                    <!-- ADJUNTOS -->
                    <li class="review-item">

                        <div class="review-icon"><i data-lucide="paperclip"></i></div>

                        <div class="review-content">
                            <span class="review-label">Archivos adjuntos</span>

                            <?php if ($adjuntos): ?>
                                <ul class="review-files">
                                    <?php foreach ($adjuntos as $adjunto): ?>
                                        <li>
                                            <?= e($adjunto['nombre']) ?>
                                            <small>(<?= e(tamano_legible($adjunto['tamano'])) ?>)</small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="review-value">Sin archivos adjuntos</span>
                            <?php endif; ?>
                        </div>

                        <a class="btn btn-pbs-outline btn-sm" href="index.php?accion=editar#seccionAdjuntos">
                            <i data-lucide="pencil"></i>
                            Editar
                        </a>

                    </li>

                </ul>

                <!-- BOTONES -->
                <form method="post" action="index.php?accion=enviar" class="form-actions justify-content-between" id="formEnviar">

                    <?= csrf_campo() ?>

                    <a href="index.php?accion=editar" class="btn btn-pbs-outline">
                        <i data-lucide="arrow-left"></i>
                        Volver
                    </a>

                    <button type="submit" class="btn btn-pbs" id="btnEnviar">
                        Enviar denuncia
                        <i data-lucide="send"></i>
                    </button>

                </form>

            </div>

        </div>


        <!-- COLUMNA DERECHA -->
        <aside class="col-lg-4">

            <div class="info-panel mb-4">

                <div class="info-heading">
                    <i data-lucide="clipboard-list"></i>
                    <h2>¿Qué debes saber?</h2>
                </div>

                <div class="info-item">
                    <div class="info-number">1</div>
                    <div>
                        <h3>Revisa tus datos</h3>
                        <p>Asegúrate de que la información sea correcta y esté completa.</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-number">2</div>
                    <div>
                        <h3>Envío confidencial</h3>
                        <p>Tu denuncia será tratada de forma confidencial por el equipo autorizado.</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-number">3</div>
                    <div>
                        <h3>Código de seguimiento</h3>
                        <p>Al enviar recibirás un código para consultar el estado de tu denuncia por correo o WhatsApp.</p>
                    </div>
                </div>

            </div>

            <?php require __DIR__ . '/partials/panel-seguridad.php'; ?>

        </aside>

    </div>

</main>
