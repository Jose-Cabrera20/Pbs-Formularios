<?php
/*
 * Pantalla 1: Datos de la denuncia.
 * Variables: $datos, $errores, $catalogo, $adjuntos, $limites, $maxArchivos
 */

$paso = 1;

// Valor de un campo para repoblar el formulario
$valor = fn(string $campo): string => (string) ($datos[$campo] ?? '');

// Clase y mensaje de error de un campo
$invalido = fn(string $campo): string => isset($errores[$campo]) ? ' is-invalid' : '';

$mensaje = function (string $campo) use ($errores): string {
    return isset($errores[$campo])
        ? '<div class="invalid-feedback">' . e($errores[$campo]) . '</div>'
        : '';
};

$modo = $valor('identificacion') ?: 'confidencial';

$modos = [
    'confidencial' => [
        'icono' => 'lock',
        'titulo' => 'Confidencial',
        'texto' => 'Tu identidad será conocida únicamente por el personal autorizado.',
    ],
    'anonimizada' => [
        'icono' => 'user-round',
        'titulo' => 'Anonimizada',
        'texto' => 'Tus datos serán tratados para reducir el riesgo de identificación.',
    ],
    'anonima' => [
        'icono' => 'eye-off',
        'titulo' => 'Anónima',
        'texto' => 'No tendrás que proporcionar tus datos personales.',
    ],
];

// Tipos por categoría para el JavaScript
$tiposPorCategoria = array_map(fn($categoria) => $categoria['tipos'], $catalogo);
?>
<main class="pbs-container pb-5">

    <?php require __DIR__ . '/partials/encabezado.php'; ?>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="row g-4 align-items-start">

        <!-- COLUMNA DEL FORMULARIO -->
        <div class="col-lg-8">

            <div class="form-panel">

                <?php if ($errores): ?>
                    <div class="alert alert-danger form-alert" role="alert">
                        <i data-lucide="circle-alert"></i>
                        <div>
                            <strong>Revisa la información marcada.</strong>
                            <?php if (isset($errores['general'])): ?>
                                <p class="mb-0"><?= e($errores['general']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form id="formDenuncia"
                      method="post"
                      action="index.php?accion=revisar"
                      enctype="multipart/form-data">

                    <?= csrf_campo() ?>

                    <!-- MODO DE IDENTIFICACIÓN -->
                    <fieldset class="mb-4" id="identificacion">

                        <legend class="section-title">
                            ¿Cómo deseas presentar tu denuncia?
                        </legend>

                        <div class="row g-3">

                            <?php foreach ($modos as $clave => $info): ?>

                                <div class="col-md-4">

                                    <label class="identification-card<?= $modo === $clave ? ' selected' : '' ?>">

                                        <input type="radio"
                                               name="identificacion"
                                               value="<?= e($clave) ?>"
                                               <?= $modo === $clave ? 'checked' : '' ?>>

                                        <div>
                                            <div class="identification-title">
                                                <i data-lucide="<?= e($info['icono']) ?>"></i>
                                                <?= e($info['titulo']) ?>
                                            </div>

                                            <p><?= e($info['texto']) ?></p>
                                        </div>

                                    </label>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <?php if (isset($errores['identificacion'])): ?>
                            <div class="text-danger small mt-2"><?= e($errores['identificacion']) ?></div>
                        <?php endif; ?>

                    </fieldset>


                    <!-- CATEGORÍA Y TIPO -->
                    <div class="row g-3 mb-3">

                        <div class="col-md-6">

                            <label for="categoria" class="form-label">
                                Categoría <span class="required">*</span>
                            </label>

                            <select class="form-select<?= $invalido('categoria') ?>" id="categoria" name="categoria" required>

                                <option value="">Selecciona una categoría</option>

                                <?php foreach ($catalogo as $clave => $categoria): ?>
                                    <option value="<?= e($clave) ?>" <?= $valor('categoria') === $clave ? 'selected' : '' ?>>
                                        <?= e($categoria['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                            <?= $mensaje('categoria') ?>

                        </div>

                        <div class="col-md-6">

                            <label for="tipo" class="form-label">
                                Tipo <span class="required">*</span>
                            </label>

                            <select class="form-select<?= $invalido('tipo') ?>" id="tipo" name="tipo" required disabled
                                    data-tipos="<?= e(json_encode($tiposPorCategoria, JSON_UNESCAPED_UNICODE)) ?>"
                                    data-seleccionado="<?= e($valor('tipo')) ?>">

                                <option value="">Selecciona un tipo</option>

                            </select>

                            <?= $mensaje('tipo') ?>

                        </div>

                    </div>


                    <!-- DATOS PERSONALES -->
                    <fieldset id="datosPersonales" class="mb-3">

                        <div class="row g-3">

                            <div class="col-md-6">

                                <label for="nombre" class="form-label">
                                    Nombre <span class="required">*</span>
                                </label>

                                <input type="text" class="form-control<?= $invalido('nombre') ?>" id="nombre" name="nombre"
                                    placeholder="Tu nombre" maxlength="<?= $limites['nombre'] ?>" required
                                    value="<?= e($valor('nombre')) ?>" autocomplete="given-name">

                                <?= $mensaje('nombre') ?>

                            </div>

                            <div class="col-md-6">

                                <label for="apellidos" class="form-label">
                                    Apellidos <span class="required">*</span>
                                </label>

                                <input type="text" class="form-control<?= $invalido('apellidos') ?>" id="apellidos" name="apellidos"
                                    placeholder="Tus apellidos" maxlength="<?= $limites['apellidos'] ?>" required
                                    value="<?= e($valor('apellidos')) ?>" autocomplete="family-name">

                                <?= $mensaje('apellidos') ?>

                            </div>

                            <div class="col-md-6">

                                <label for="correo" class="form-label">
                                    Correo electrónico
                                    <span class="required">*</span>
                                </label>

                                <input type="email" class="form-control<?= $invalido('correo') ?>" id="correo" name="correo"
                                    placeholder="correo@ejemplo.com" maxlength="<?= $limites['correo'] ?>" required
                                    value="<?= e($valor('correo')) ?>" autocomplete="email">

                                <?= $mensaje('correo') ?>

                            </div>

                            <div class="col-md-6">

                                <label for="telefono" class="form-label">
                                    Teléfono <span class="required">*</span>
                                </label>

                                <input type="tel" class="form-control<?= $invalido('telefono') ?>" id="telefono" name="telefono"
                                    placeholder="+504 0000-0000" maxlength="<?= $limites['telefono'] ?>" required
                                    pattern="[0-9+\(\)\-\s]{7,25}"
                                    title="Solo números, espacios, +, - y paréntesis (mínimo 7)."
                                    value="<?= e($valor('telefono')) ?>" autocomplete="tel">

                                <?= $mensaje('telefono') ?>

                            </div>

                        </div>

                    </fieldset>


                    <!-- DATOS DEL INCIDENTE -->
                    <div class="row g-3 mb-3">

                        <div class="col-md-6">

                            <label for="fecha" class="form-label">
                                Fecha del incidente
                            </label>

                            <input type="date" class="form-control<?= $invalido('fecha') ?>" id="fecha" name="fecha"
                                value="<?= e($valor('fecha')) ?>">

                            <?= $mensaje('fecha') ?>

                        </div>

                        <div class="col-md-6">

                            <label for="lugar" class="form-label">
                                Lugar <span class="required">*</span>
                            </label>

                            <input type="text" class="form-control<?= $invalido('lugar') ?>" id="lugar" name="lugar"
                                maxlength="<?= $limites['lugar'] ?>"
                                placeholder="Indica el lugar del incidente" required
                                value="<?= e($valor('lugar')) ?>">

                            <?= $mensaje('lugar') ?>

                        </div>

                    </div>


                    <!-- PERSONA A DENUNCIAR -->
                    <div class="mb-3">

                        <label for="persona" class="form-label">
                            Persona a denunciar
                            <span class="required">*</span>
                        </label>

                        <input type="text" class="form-control<?= $invalido('persona') ?>" id="persona" name="persona"
                            maxlength="<?= $limites['persona'] ?>"
                            placeholder="Nombre o cargo de la persona involucrada" required
                            value="<?= e($valor('persona')) ?>">

                        <?= $mensaje('persona') ?>

                    </div>


                    <!-- DESCRIPCIÓN -->
                    <div class="mb-3">

                        <label for="descripcion" class="form-label">
                            Descripción de la denuncia
                            <span class="required">*</span>
                        </label>

                        <textarea class="form-control<?= $invalido('descripcion') ?>" id="descripcion" name="descripcion"
                            rows="5" maxlength="<?= $limites['descripcion'] ?>"
                            placeholder="Describe con el mayor detalle posible el incidente que deseas denunciar."
                            required><?= e($valor('descripcion')) ?></textarea>

                        <?= $mensaje('descripcion') ?>

                        <div class="character-counter">
                            <span id="contador">0</span> / <?= $limites['descripcion'] ?> caracteres
                        </div>

                    </div>


                    <!-- ARCHIVOS ADJUNTOS -->
                    <div class="mb-4" id="seccionAdjuntos">

                        <label for="adjuntos" class="form-label">
                            Archivos adjuntos (opcional)
                        </label>

                        <label class="upload-area" id="uploadArea" for="adjuntos">

                            <i data-lucide="cloud-upload"></i>

                            <strong>
                                Selecciona un archivo o arrástralo aquí
                            </strong>

                            <small>
                                PDF, JPG, PNG, DOC y DOCX.
                                Hasta <?= (int) $maxArchivos ?> archivos de 10 MB cada uno.
                            </small>

                        </label>

                        <input type="file" class="visually-hidden" id="adjuntos" name="adjuntos[]"
                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple
                            data-maximo="<?= (int) $maxArchivos ?>">

                        <!-- Archivos ya recibidos por el servidor -->
                        <div id="adjuntosGuardados" class="mt-2">

                            <?php foreach ($adjuntos as $id => $adjunto): ?>

                                <div class="file-item" data-guardado>

                                    <input type="hidden" name="conservar_adjuntos[]" value="<?= e($id) ?>">

                                    <i data-lucide="<?= in_array($adjunto['extension'], ['jpg', 'jpeg', 'png'], true) ? 'image' : 'file-text' ?>"></i>

                                    <span class="flex-grow-1">
                                        <?= e($adjunto['nombre']) ?>
                                        <small class="text-muted">(<?= e(tamano_legible($adjunto['tamano'])) ?>)</small>
                                    </span>

                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-eliminar-guardado
                                            aria-label="Eliminar <?= e($adjunto['nombre']) ?>">
                                        Eliminar
                                    </button>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <!-- Archivos nuevos (los agrega el JavaScript) -->
                        <div id="listaArchivos"></div>

                        <div id="errorArchivos" class="text-danger small" role="alert"><?= e($errores['adjuntos'] ?? '') ?></div>

                    </div>


                    <!-- BOTÓN SIGUIENTE -->
                    <div class="form-actions">

                        <button type="submit" class="btn btn-pbs" id="btnSiguiente">

                            Siguiente
                            <i data-lucide="arrow-right"></i>

                        </button>

                    </div>

                </form>

            </div>

        </div>


        <!-- COLUMNA DERECHA -->
        <aside class="col-lg-4">

            <!-- TARJETA INFORMATIVA -->
            <div class="info-panel mb-4">

                <div class="info-heading">

                    <i data-lucide="clipboard-list"></i>

                    <h2>¿Qué debes saber?</h2>

                </div>

                <div class="info-item">

                    <div class="info-number">1</div>

                    <div>
                        <h3>Confidencialidad</h3>

                        <p>
                            La información será tratada de manera
                            confidencial por el equipo autorizado.
                        </p>
                    </div>

                </div>

                <div class="info-item">

                    <div class="info-number">2</div>

                    <div>
                        <h3>Seguimiento</h3>

                        <p>
                            Al registrar tu denuncia recibirás un código
                            para consultar su estado por correo o WhatsApp.
                        </p>
                    </div>

                </div>

                <div class="info-item">

                    <div class="info-number">3</div>

                    <div>
                        <h3>Uso responsable</h3>

                        <p>
                            Utiliza este canal de forma responsable,
                            transparente y de buena fe.
                        </p>
                    </div>

                </div>

            </div>

            <?php require __DIR__ . '/partials/panel-seguridad.php'; ?>

        </aside>

    </div>

</main>


<!-- MODAL DE PRIVACIDAD -->
<div class="modal fade" id="modalPrivacidad" tabindex="-1" aria-labelledby="tituloPrivacidad" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title" id="tituloPrivacidad">
                    Política de Privacidad
                </h5>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>

            </div>

            <div class="modal-body">

                <p>
                    Versión de desarrollo. En este apartado
                    se incorporará la Política de Privacidad
                    oficial de PBS.
                </p>

                <p>
                    Utiliza únicamente información ficticia
                    durante las pruebas del formulario.
                </p>

            </div>

            <div class="modal-footer">

                <button type="button" class="btn btn-pbs" data-bs-dismiss="modal">

                    Entendido

                </button>

            </div>

        </div>

    </div>

</div>
