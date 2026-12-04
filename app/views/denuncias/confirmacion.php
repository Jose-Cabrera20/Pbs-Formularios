<?php
/*
 * Pantalla 3: Confirmación.
 * Variables: $confirmacion (codigo, fecha, modo, demo)
 */

$paso = 3;

// Mensaje ya escrito con el código, para correo y WhatsApp
$mensajeConsulta = 'Hola, quiero consultar el estado de mi denuncia. '
    . 'Mi código de seguimiento es ' . $confirmacion['codigo'] . '.';

$asuntoConsulta = 'Consulta de denuncia ' . $confirmacion['codigo'];

$esAnonimo = in_array($confirmacion['identificacion'] ?? '', ['anonima', 'anonimizada'], true);
?>
<main class="pbs-container pb-5">

    <?php require __DIR__ . '/partials/encabezado.php'; ?>

    <div class="row g-4 align-items-start">

        <!-- COLUMNA DE CONFIRMACIÓN -->
        <div class="col-lg-8">

            <div class="form-panel confirmation-panel">

                <?php if (!empty($confirmacion['demo'])): ?>
                    <div class="alert alert-warning form-alert text-start" role="status">
                        <i data-lucide="flask-conical"></i>
                        <div>
                            <strong>Versión de desarrollo.</strong>
                            El código y la fecha son de ejemplo: la denuncia no se guardó.
                            El registro real se programará con la base de datos (Fases 4 y 5).
                        </div>
                    </div>
                <?php endif; ?>

                <div class="success-icon" aria-hidden="true">
                    <i data-lucide="circle-check"></i>
                </div>

                <h2 class="confirmation-title">¡Denuncia enviada con éxito!</h2>

                <p class="confirmation-text">
                    Hemos recibido tu denuncia y será gestionada de forma confidencial.
                </p>

                <!-- DATOS DEL ENVÍO -->
                <div class="row g-3 confirmation-cards">

                    <div class="col-md-4">
                        <div class="confirmation-card">
                            <div class="review-icon"><i data-lucide="file-text"></i></div>
                            <div>
                                <span class="confirmation-label">Código de seguimiento</span>
                                <strong class="confirmation-value" id="codigoSeguimiento"><?= e($confirmacion['codigo']) ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="confirmation-card">
                            <div class="review-icon"><i data-lucide="calendar"></i></div>
                            <div>
                                <span class="confirmation-label">Fecha de envío</span>
                                <strong class="confirmation-value"><?= e($confirmacion['fecha']) ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="confirmation-card">
                            <div class="review-icon"><i data-lucide="shield"></i></div>
                            <div>
                                <span class="confirmation-label">Modo de identificación</span>
                                <strong class="confirmation-value"><?= e($confirmacion['modo']) ?></strong>
                            </div>
                        </div>
                    </div>

                </div>

                <p class="confirmation-note">
                    <i data-lucide="info"></i>
                    Anota tu código de seguimiento. Por seguridad, esta página no se puede volver a abrir.
                </p>

                <div class="confirmation-actions">
                    <a href="index.php?accion=finalizar" class="btn btn-pbs">
                        Finalizar
                    </a>
                </div>

            </div>

        </div>


        <!-- COLUMNA DERECHA -->
        <aside class="col-lg-4">

            <div class="info-panel mb-4">

                <div class="info-heading">
                    <i data-lucide="clipboard-list"></i>
                    <h2>¿Qué sigue ahora?</h2>
                </div>

                <div class="info-item">
                    <div class="info-number">1</div>
                    <div>
                        <h3>Guarda tu código de seguimiento</h3>
                        <p>Lo necesitarás para consultar el estado de tu denuncia.</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-number">2</div>
                    <div>
                        <h3>Consulta el estado cuando lo necesites</h3>
                        <p>Escríbenos indicando tu código de seguimiento:</p>

                        <div class="contact-links">

                            <a class="contact-link" href="<?= e(enlace_correo($asuntoConsulta, $mensajeConsulta)) ?>">
                                <i data-lucide="mail"></i>
                                <span><?= e(contacto()['correo']) ?></span>
                            </a>

                            <a class="contact-link" href="<?= e(enlace_whatsapp($mensajeConsulta)) ?>" target="_blank" rel="noopener noreferrer">
                                <i data-lucide="message-circle"></i>
                                <span>WhatsApp <?= e(contacto()['whatsapp']) ?></span>
                            </a>

                        </div>

                        <?php if ($esAnonimo): ?>
                            <p class="contact-note">
                                Elegiste un modo que protege tu identidad. Ten en cuenta que tu correo
                                o número de WhatsApp pueden identificarte al escribirnos.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-number">3</div>
                    <div>
                        <h3>Nuestro equipo evaluará la información</h3>
                        <p>Se analizarán los detalles proporcionados de forma confidencial.</p>
                    </div>
                </div>

            </div>

            <?php require __DIR__ . '/partials/panel-seguridad.php'; ?>

        </aside>

    </div>

</main>
