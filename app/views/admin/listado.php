<?php
/*
 * Listado de denuncias con resumen, filtros y paginación.
 * Variables: $filtros, $hayFiltros, $denuncias, $total, $pagina, $paginas,
 *            $porPagina, $resumen, $categorias, $estados, $modos
 */

// Enlace al listado con los filtros actuales y cambios puntuales
$enlace = function (array $cambios = []) use ($filtros, $pagina): string {
    $parametros = array_filter(
        array_merge($filtros, ['pagina' => $pagina > 1 ? (string) $pagina : ''], $cambios),
        fn($valor) => $valor !== '' && $valor !== null
    );

    return 'admin.php' . ($parametros ? '?' . http_build_query($parametros) : '');
};

// Enlace al detalle que recuerda los filtros para poder volver
$enlaceDetalle = function (int $id) use ($filtros, $pagina): string {
    $parametros = array_filter(
        array_merge(['accion' => 'ver', 'id' => (string) $id], $filtros, ['pagina' => $pagina > 1 ? (string) $pagina : '']),
        fn($valor) => $valor !== ''
    );

    return 'admin.php?' . http_build_query($parametros);
};

$tarjetas = [
    ''            => ['Total', 'inbox', $resumen['total']],
    'recibida'    => ['Recibidas', 'mail-open', $resumen['recibida']],
    'en_revision' => ['En revisión', 'search', $resumen['en_revision']],
    'cerrada'     => ['Cerradas', 'circle-check', $resumen['cerrada']],
];

$primera = $total > 0 ? ($pagina - 1) * $porPagina + 1 : 0;
?>
<main class="pbs-container panel-main">

    <div class="panel-heading">
        <div>
            <h1>Denuncias recibidas</h1>
            <p>Consulta las denuncias registradas en el Canal de Denuncias.</p>
        </div>
    </div>

    <!-- RESUMEN POR ESTADO (cada tarjeta filtra el listado) -->
    <section class="stat-grid" aria-label="Resumen por estado">

        <?php foreach ($tarjetas as $estado => [$etiqueta, $icono, $cantidad]): ?>

            <a href="<?= e($enlace(['estado' => $estado, 'pagina' => ''])) ?>"
               class="stat-card<?= $filtros['estado'] === $estado ? ' active' : '' ?>"
               <?= $filtros['estado'] === $estado ? 'aria-current="true"' : '' ?>>
                <span class="stat-icon"><i data-lucide="<?= e($icono) ?>"></i></span>
                <span>
                    <span class="stat-number"><?= (int) $cantidad ?></span>
                    <span class="stat-label"><?= e($etiqueta) ?></span>
                </span>
            </a>

        <?php endforeach; ?>

    </section>

    <!-- FILTROS -->
    <form method="get" action="admin.php" class="panel-card filter-bar" role="search">

        <div class="filter-field filter-search">
            <label for="busqueda" class="form-label">Buscar</label>
            <div class="input-icon">
                <i data-lucide="search"></i>
                <input type="search" class="form-control" id="busqueda" name="busqueda"
                       value="<?= e($filtros['busqueda']) ?>" maxlength="100"
                       placeholder="Código, persona denunciada o lugar">
            </div>
        </div>

        <div class="filter-field">
            <label for="estado" class="form-label">Estado</label>
            <select class="form-select" id="estado" name="estado">
                <option value="">Todos</option>
                <?php foreach ($estados as $clave => $nombre): ?>
                    <option value="<?= e($clave) ?>" <?= $filtros['estado'] === $clave ? 'selected' : '' ?>><?= e($nombre) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="modo" class="form-label">Identificación</label>
            <select class="form-select" id="modo" name="modo">
                <option value="">Todas</option>
                <?php foreach ($modos as $clave => $nombre): ?>
                    <option value="<?= e($clave) ?>" <?= $filtros['modo'] === $clave ? 'selected' : '' ?>><?= e($nombre) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="categoria" class="form-label">Categoría</label>
            <select class="form-select" id="categoria" name="categoria">
                <option value="">Todas</option>
                <?php foreach ($categorias as $clave => $nombre): ?>
                    <option value="<?= e($clave) ?>" <?= $filtros['categoria'] === $clave ? 'selected' : '' ?>><?= e($nombre) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-pbs">
                <i data-lucide="filter"></i>
                Filtrar
            </button>
            <?php if ($hayFiltros): ?>
                <a href="admin.php" class="btn btn-outline-pbs">Limpiar</a>
            <?php endif; ?>
        </div>

    </form>

    <!-- TABLA -->
    <section class="panel-card table-card">

        <div class="table-caption">
            <?php if ($total > 0): ?>
                Mostrando <?= $primera ?>–<?= $primera + count($denuncias) - 1 ?> de <?= $total ?>
                denuncia<?= $total === 1 ? '' : 's' ?>
            <?php endif; ?>
        </div>

        <?php if (!$denuncias): ?>

            <div class="empty-state">
                <i data-lucide="inbox"></i>
                <p>
                    <?= $hayFiltros
                        ? 'No hay denuncias que coincidan con los filtros.'
                        : 'Todavía no se ha recibido ninguna denuncia.' ?>
                </p>
            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table panel-table align-middle mb-0">

                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Recibida</th>
                            <th scope="col">Identificación</th>
                            <th scope="col">Categoría y tipo</th>
                            <th scope="col">Persona denunciada</th>
                            <th scope="col" class="text-center">Evidencias</th>
                            <th scope="col">Estado</th>
                            <th scope="col"><span class="visually-hidden">Acciones</span></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($denuncias as $denuncia): ?>

                            <tr>
                                <td>
                                    <a href="<?= e($enlaceDetalle((int) $denuncia['id'])) ?>" class="codigo">
                                        <?= e($denuncia['codigo']) ?>
                                    </a>
                                </td>
                                <td class="text-nowrap"><?= e(fecha_hora($denuncia['creada_en'])) ?></td>
                                <td>
                                    <span class="badge-modo modo-<?= e($denuncia['identificacion']) ?>">
                                        <?= e($modos[$denuncia['identificacion']] ?? $denuncia['identificacion']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="d-block fw-semibold"><?= e($denuncia['categoria']) ?></span>
                                    <span class="text-muted small"><?= e($denuncia['tipo']) ?></span>
                                </td>
                                <td class="celda-texto"><?= e($denuncia['persona_denunciada']) ?></td>
                                <td class="text-center">
                                    <?php if ((int) $denuncia['evidencias'] > 0): ?>
                                        <span class="evidencias-count">
                                            <i data-lucide="paperclip"></i>
                                            <?= (int) $denuncia['evidencias'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge-estado estado-<?= e($denuncia['estado']) ?>">
                                        <?= e($estados[$denuncia['estado']] ?? $denuncia['estado']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e($enlaceDetalle((int) $denuncia['id'])) ?>" class="btn btn-sm btn-outline-pbs"
                                       aria-label="Ver la denuncia <?= e($denuncia['codigo']) ?>">
                                        Ver
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php if ($paginas > 1): ?>

            <nav class="panel-pagination" aria-label="Páginas del listado">

                <ul class="pagination mb-0">

                    <li class="page-item<?= $pagina <= 1 ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e($enlace(['pagina' => (string) ($pagina - 1)])) ?>">Anterior</a>
                    </li>

                    <?php for ($numero = 1; $numero <= $paginas; $numero++): ?>
                        <li class="page-item<?= $numero === $pagina ? ' active' : '' ?>">
                            <a class="page-link" href="<?= e($enlace(['pagina' => (string) $numero])) ?>"
                               <?= $numero === $pagina ? 'aria-current="page"' : '' ?>><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item<?= $pagina >= $paginas ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e($enlace(['pagina' => (string) ($pagina + 1)])) ?>">Siguiente</a>
                    </li>

                </ul>

            </nav>

        <?php endif; ?>

    </section>

</main>
