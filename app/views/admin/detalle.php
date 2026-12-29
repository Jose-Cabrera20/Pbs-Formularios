<?php
/*
 * Detalle de una denuncia con sus evidencias.
 * Variables: $denuncia, $evidencias, $historial, $estados, $modos, $visibles,
 *            $volver, $puedeGestionar, $urlEstado, $largoComentario,
 *            $estadoOk, $estadoError, $estadoElegido, $comentarioPrevio
 */

$modo    = $denuncia['identificacion'];
$anonima = $modo === 'anonima';

$nombreCompleto = trim(($denuncia['nombre'] ?? '') . ' ' . ($denuncia['apellidos'] ?? ''));

$iconoArchivo = fn(string $extension): string => match (strtolower($extension)) {
    'jpg', 'jpeg', 'png' => 'image',
    'pdf'                => 'file-text',
    default              => 'file',
};

$estadoActual = $denuncia['estado'];

// Estado preseleccionado en la tarjeta de gestión: el que se intentó
// elegir si hubo un error, o el siguiente paso natural.
$siguiente = ['recibida' => 'en_revision', 'en_revision' => 'cerrada', 'cerrada' => 'en_revision'];
$elegido   = $estadoElegido ?? $siguiente[$estadoActual] ?? $estadoActual;

$iconoEstado = fn(string $estado): string => match ($estado) {
    'en_revision' => 'search',
    'cerrada'     => 'circle-check',
    default       => 'mail-open',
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

    <?php if ($estadoOk): ?>
        <div class="alert alert-success panel-alert" role="status">
            <i data-lucide="circle-check"></i>
            <span><?= e($estadoOk) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($estadoError): ?>
        <div class="alert alert-danger panel-alert" role="alert">
            <i data-lucide="circle-alert"></i>
            <span><?= e($estadoError) ?></span>
        </div>
    <?php endif; ?>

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

            <!-- HISTORIAL DE ESTADOS -->
            <section class="panel-card detail-card">

                <h2 class="detail-title">
                    <i data-lucide="history"></i>
                    Historial
                </h2>

                <ol class="timeline">

                    <?php foreach ($historial as $cambio): ?>

                        <li class="timeline-item">

                            <span class="timeline-dot estado-<?= e($cambio['estado_nuevo']) ?>" aria-hidden="true">
                                <i data-lucide="<?= e($iconoEstado($cambio['estado_nuevo'])) ?>"></i>
                            </span>

                            <div class="timeline-body">

                                <div class="timeline-title">
                                    <span class="badge-estado estado-<?= e($cambio['estado_anterior']) ?>"><?= e($estados[$cambio['estado_anterior']] ?? $cambio['estado_anterior']) ?></span>
                                    <i data-lucide="arrow-right" class="timeline-arrow" aria-label="a"></i>
                                    <span class="badge-estado estado-<?= e($cambio['estado_nuevo']) ?>"><?= e($estados[$cambio['estado_nuevo']] ?? $cambio['estado_nuevo']) ?></span>
                                </div>

                                <div class="timeline-meta">
                                    <?= e(fecha_hora($cambio['creado_en'])) ?> · <?= e($cambio['administrador_nombre']) ?>
                                </div>

                                <?php if ($cambio['comentario'] !== null && $cambio['comentario'] !== ''): ?>
                                    <p class="timeline-comment"><?= nl2br(e($cambio['comentario'])) ?></p>
                                <?php endif; ?>

                            </div>

                        </li>

                    <?php endforeach; ?>

                    <!-- Punto de partida: la denuncia llega por el canal -->
                    <li class="timeline-item">

                        <span class="timeline-dot estado-recibida" aria-hidden="true">
                            <i data-lucide="inbox"></i>
                        </span>

                        <div class="timeline-body">
                            <div class="timeline-title">Denuncia recibida por el canal</div>
                            <div class="timeline-meta"><?= e(fecha_hora($denuncia['creada_en'])) ?></div>
                        </div>

                    </li>

                </ol>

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

            <?php if ($puedeGestionar): ?>
            <!-- GESTIÓN: CAMBIO DE ESTADO -->
            <section class="panel-card detail-card">

                <h2 class="detail-title">
                    <i data-lucide="clipboard-check"></i>
                    Gestión
                </h2>

                <form method="post" action="<?= e($urlEstado) ?>" id="formEstado" novalidate
                      data-actual="<?= e($estadoActual) ?>"
                      data-estados="<?= e(json_encode($estados, JSON_UNESCAPED_UNICODE)) ?>">

                    <?= csrf_campo() ?>

                    <input type="hidden" name="estado_actual" value="<?= e($estadoActual) ?>">

                    <div class="mb-3">
                        <label for="nuevoEstado" class="form-label">Cambiar estado a</label>
                        <select class="form-select" id="nuevoEstado" name="estado">
                            <?php foreach ($estados as $clave => $nombre): ?>
                                <option value="<?= e($clave) ?>"
                                    <?= $clave === $elegido ? 'selected' : '' ?>
                                    <?= $clave === $estadoActual ? 'disabled' : '' ?>>
                                    <?= e($nombre) ?><?= $clave === $estadoActual ? ' (actual)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="comentario" class="form-label">
                            Comentario
                            <span class="required" id="comentarioObligatorio" hidden>*</span>
                        </label>
                        <textarea class="form-control" id="comentario" name="comentario" rows="4"
                                  maxlength="<?= (int) $largoComentario ?>"
                                  aria-describedby="ayudaComentario"
                                  placeholder="Ej.: Se asignó a Recursos Humanos para su investigación."><?= e($comentarioPrevio) ?></textarea>
                        <div class="form-text" id="ayudaComentario">
                            Obligatorio al cerrar una denuncia o al reabrir una cerrada.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-pbs w-100">
                        <i data-lucide="refresh-cw"></i>
                        Actualizar estado
                    </button>

                </form>

            </section>
            <?php endif; ?>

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

    <?php if ($puedeGestionar): ?>
    <!-- CONFIRMACIÓN DEL CAMBIO DE ESTADO -->
    <div class="modal fade" id="modalEstado" tabindex="-1" aria-labelledby="tituloModalEstado" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalEstado">Confirmar cambio de estado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <p class="mb-0">
                        ¿Cambiar <strong><?= e($denuncia['codigo']) ?></strong>
                        de <strong id="modalDesde"></strong> a <strong id="modalHacia"></strong>?
                        Quedará registrado en el historial con tu nombre.
                    </p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-pbs" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-pbs" id="confirmarEstado">Sí, cambiar</button>
                </div>

            </div>

        </div>

    </div>
    <?php endif; ?>

</main>
