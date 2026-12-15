
    <!-- MODAL DE CONTACTO (se abre desde "Contacto" en el menú) -->
    <div class="modal fade" id="modalContacto" tabindex="-1" aria-labelledby="tituloContacto" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title" id="tituloContacto">
                        Contacto
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>

                </div>

                <div class="modal-body">

                    <p>
                        Para consultar el estado de una denuncia, escríbenos
                        indicando tu código de seguimiento (por ejemplo, DEN-2026-0001).
                    </p>

                    <div class="contact-links">

                        <a class="contact-link" href="<?= e(enlace_correo('Consulta de denuncia')) ?>">
                            <i data-lucide="mail"></i>
                            <span><?= e(contacto()['correo']) ?></span>
                        </a>

                        <a class="contact-link" href="<?= e(enlace_whatsapp()) ?>" target="_blank" rel="noopener noreferrer">
                            <i data-lucide="message-circle"></i>
                            <span>WhatsApp <?= e(contacto()['whatsapp']) ?></span>
                        </a>

                    </div>

                    <p class="contact-note">
                        Si presentaste tu denuncia de forma anónima o anonimizada, ten en cuenta que tu
                        correo o número de WhatsApp pueden identificarte al escribirnos.
                    </p>

                </div>

            </div>

        </div>

    </div>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Calendario en español (flatpickr) -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/es.js"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

    <!-- JavaScript personalizado -->
    <script src="assets/js/denuncias.js?v=<?= filemtime(__DIR__ . '/../../../public/assets/js/denuncias.js') ?>"></script>

    <!-- Inicializar iconos -->
    <script>
        lucide.createIcons();
    </script>

</body>
</html>
