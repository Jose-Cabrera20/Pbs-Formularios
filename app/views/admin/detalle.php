<?php
/*
 * Detalle de una denuncia con sus evidencias.
 * Variables: $denuncia, $evidencias, $estados, $modos, $visibles, $volver
 */

$modo    = $denuncia['identificacion'];
$anonima = $modo === 'anonima';

$nombreCompleto = trim(($denuncia['nombre'] ?? '') . ' ' . ($denuncia['apellidos'] ?? ''));

$iconoArchivo = fn(string $extension): string => match (strtolower($extension)) {
    'jpg', 'jpeg', 'png' => 'image',
    'pdf'                => 'file-text',
    default              => 'file',
};
?>
<main class="pbs-container panel-main">

    <a href="<?= e($volver) ?>" class="back-link">
        <i data-lucide="arrow-left"></i>
        Volver al listado
    </a>

    <div class="panel-heading detail-heading">

        <div>
            <span class="heading-label">Código de seguimiento</span>
            <h1><?= e($denuncia['codigo']) ?></h1>
        </div>

        <div class="heading-badges">
            <span class="badge-modo modo-<?= e($modo) ?>"><?= e($modos[$modo] ?? $modo) ?></span>
            <span class="badge-estado estado-<?= e($denuncia['estado']) ?>">
                <?= e($estados[$denuncia['estado']] ?? $denuncia['estado']) ?>
            </span>
        </div>

    </div>

    <div class="row g-4 align-items-start">

        <div class="col-lg-8">

            <!-- INCIDENTE -->
            <section class="panel-card detail-card">

                <h2 class="detail-title">
                    <i data-lucide="file-text"></i>
                    Datos de la denuncia
                </h2>

                <dl class="detail-list">

                    <div>
                        <dt>Categoría</dt>
                        <dd><?= e($denuncia['categoria']) ?></dd>
                    </div>

                    <div>
                        <dt>Tipo</dt>
                        <dd><?= e($denuncia['tipo']) ?></dd>
                    </div>

                    <div>
                        <dt>Fecha del incidente</dt>
                        <dd><?= $denuncia['fecha_incidente'] ? e(fecha_corta($denuncia['fecha_incidente'])) : '<span class="text-muted">No indicada</span>' ?></dd>
                    </div>

                    <div>
                        <dt>Lugar</dt>
                        <dd><?= e($denuncia['lugar']) ?></dd>
                    </div>

                    <div class="detail-wide">
                        <dt>Persona a denunciar</dt>
                        <dd><?= e($denuncia['persona_denunciada']) ?></dd>
                    </div>

                    <div class="detail-wide">
                        <dt>Descripción</dt>
                        <dd class="detail-description"><?= nl2br(e($denuncia['descripcion'])) ?></dd>
                    </div>

                </dl>

            </section>

            <!-- EVIDENCIAS -->
            <section class="panel-card detail-card">

                <h2 class="detail-title">
                    <i data-lucide="paperclip"></i>
                    Evidencias
                    <span class="detail-count"><?= count($evidencias) ?></span>
                </h2>

                <?php if (!$evidencias): ?>

                    <p class="text-muted mb-0">La denuncia no tiene archivos adjuntos.</p>

                <?php else: ?>

                    <ul class="evidence-list">

                        <?php foreach ($evidencias as $evidencia): ?>

                            <li class="evidence-item">

                                <i data-lucide="<?= e($iconoArchivo($evidencia['extension'])) ?>"></i>

                                <div class="evidence-name">
                                    <span><?= e($evidencia['nombre_original']) ?></span>
                                    <small><?= e(strtoupper($evidencia['extension'])) ?> · <?= e(tamano_legible((int) $evidencia['tamano'])) ?></small>
                                </div>

                                <div class="evidence-actions">

                                    <?php if (in_array(strtolower($evidencia['extension']), $visibles, true)): ?>
                                        <a href="admin.php?accion=evidencia&amp;id=<?= (int) $evidencia['id'] ?>&amp;modo=ver"
                                           class="btn btn-sm btn-outline-pbs" target="_blank" rel="noopener noreferrer">
                                            <i data-lucide="eye"></i>
                                            Ver
                                        </a>
                                    <?php endif; ?>

                                    <a href="admin.php?accion=evidencia&amp;id=<?= (int) $evidencia['id'] ?>"
                                       class="btn btn-sm btn-pbs">
                                        <i data-lucide="download"></i>
                                        Descargar
                                    </a>

                                </div>

                            </li>

                        <?php endforeach; ?>

                    </ul>

                <?php endif; ?>

            </section>

        </div>

        <div class="col-lg-4">

            <!-- REGISTRO -->
            <section class="panel-card detail-card">

                <h2 class="detail-title">
                    <i data-lucide="calendar-clock"></i>
                    Registro
                </h2>

                <dl class="detail-list detail-list-single">

                    <div>
                        <dt>Recibida</dt>
                        <dd><?= e(fecha_hora($denuncia['creada_en'])) ?></dd>
                    </div>

                    <div>
                        <dt>Última actualización</dt>
                        <dd><?= $denuncia['actualizada_en'] ? e(fecha_hora($denuncia['actualizada_en'])) : '<span class="text-muted">Sin cambios</span>' ?></dd>
                    </div>

                    <div>
                        <dt>Estado</dt>
                        <dd><?= e($estados[$denuncia['estado']] ?? $denuncia['estado']) ?></dd>
                    </div>

                </dl>

            </section>

            <!-- DENUNCIANTE -->
            <section class="panel-card detail-card">

                <h2 class="detail-title">
                    <i data-lucide="user-round"></i>
                    Denunciante
                </h2>

                <?php if ($anonima): ?>

                    <div class="anon-note">
                        <i data-lucide="eye-off"></i>
                        <p>Denuncia anónima: la persona no proporcionó datos personales.</p>
                    </div>

                <?php else: ?>

                    <?php if ($modo === 'anonimizada'): ?>
                        <div class="anon-note anon-note-warning">
                            <i data-lucide="shield-alert"></i>
                            <p>Modo anonimizado: trata estos datos con reserva. El procedimiento definitivo está pendiente de aprobación.</p>
                        </div>
                    <?php endif; ?>

                    <dl class="detail-list detail-list-single">

                        <div>
                            <dt>Nombre</dt>
                            <dd><?= e($nombreCompleto) ?></dd>
                        </div>

                        <div>
                            <dt>Correo electrónico</dt>
                            <dd><a href="mailto:<?= e($denuncia['correo']) ?>"><?= e($denuncia['correo']) ?></a></dd>
                        </div>

                        <div>
                            <dt>Teléfono</dt>
                            <dd><?= e($denuncia['telefono']) ?></dd>
                        </div>

                    </dl>

                <?php endif; ?>

            </section>

        </div>

    </div>

</main>
