<?php
/*
 * Cuentas del panel (solo superadmin).
 * Variables: $cuentas, $roles, $usuario
 */

$explicacion = [
    'superadmin' => ['shield-check', 'Hace todo y crea usuarios'],
    'admin'      => ['clipboard-check', 'Hace todo, menos crear usuarios'],
    'lectura'    => ['eye', 'Consulta las denuncias, no cambia nada'],
];
?>
<main class="pbs-container panel-main">

    <div class="panel-heading">
        <div>
            <h1>Usuarios</h1>
            <p>Personas que pueden entrar al panel y lo que puede hacer cada una.</p>
        </div>
        <a href="admin.php?accion=usuario_nuevo" class="btn btn-pbs">
            <i data-lucide="user-plus"></i>
            Nuevo usuario
        </a>
    </div>

    <section class="rol-grid" aria-label="Qué puede hacer cada rol">

        <?php foreach ($explicacion as $clave => [$icono, $texto]): ?>
            <div class="stat-card rol-info">
                <span class="stat-icon rol-<?= e($clave) ?>"><i data-lucide="<?= e($icono) ?>"></i></span>
                <span>
                    <strong class="d-block"><?= e($roles[$clave]) ?></strong>
                    <span class="stat-label"><?= e($texto) ?></span>
                </span>
            </div>
        <?php endforeach; ?>

    </section>

    <section class="panel-card table-card" aria-label="Lista de usuarios">

        <div class="table-responsive">

            <table class="table panel-table align-middle mb-0">

                <thead>
                    <tr>
                        <th scope="col">Persona</th>
                        <th scope="col">Rol</th>
                        <th scope="col">Cuenta</th>
                        <th scope="col">Último acceso</th>
                        <th scope="col"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($cuentas as $cuenta): ?>

                        <tr>
                            <td>
                                <span class="d-block fw-bold">
                                    <?= e($cuenta['nombre']) ?>
                                    <?php if ((int) $cuenta['id'] === $usuario['id']): ?>
                                        <span class="fw-normal text-muted">(tú)</span>
                                    <?php endif; ?>
                                </span>
                                <span class="text-muted small"><?= e($cuenta['usuario']) ?></span>
                            </td>
                            <td><span class="badge-rol rol-<?= e($cuenta['rol']) ?>"><?= e($roles[$cuenta['rol']]) ?></span></td>
                            <td>
                                <?php if ((int) $cuenta['activo'] === 1): ?>
                                    Activa
                                <?php else: ?>
                                    <span class="cuenta-inactiva">Desactivada</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?= $cuenta['ultimo_acceso']
                                    ? e(fecha_hora($cuenta['ultimo_acceso']))
                                    : '<span class="text-muted">Todavía no ha entrado</span>' ?>
                            </td>
                            <td class="text-end">
                                <?php if ($cuenta['rol'] !== 'superadmin'): ?>
                                    <a href="admin.php?accion=usuario&amp;id=<?= (int) $cuenta['id'] ?>" class="btn btn-sm btn-outline-pbs"
                                       aria-label="Editar a <?= e($cuenta['nombre']) ?>">
                                        Editar
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>
