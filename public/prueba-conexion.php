<?php

/*
 * ========================================
 * PÁGINA DE PRUEBA DE CONEXIÓN (TEMPORAL)
 * ========================================
 * Abre: http://localhost:8080/pbs-formularios/public/prueba-conexion.php
 *
 * Revisa que PHP se conecte a la base y que todo esté en su lugar.
 * Solo funciona con 'modo_desarrollo' => true en config/app.php.
 *
 * PARA ELIMINARLA: borra este archivo. Nada más depende de él.
 */

declare(strict_types=1);

$config = require __DIR__ . '/../config/app.php';

if (empty($config['modo_desarrollo'])) {
    http_response_code(404);
    exit;
}

date_default_timezone_set($config['zona_horaria']);

require __DIR__ . '/../app/Database.php';

$db = require __DIR__ . '/../config/database.php';

$pruebas = [];

function prueba(array &$pruebas, string $nombre, bool $ok, string $detalle = ''): void
{
    $pruebas[] = ['nombre' => $nombre, 'ok' => $ok, 'detalle' => $detalle];
}

function h(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}


// 1. PHP
prueba($pruebas, 'Versión de PHP', version_compare(PHP_VERSION, '8.1', '>='), PHP_VERSION);
prueba($pruebas, 'Extensión pdo_mysql', extension_loaded('pdo_mysql'));
prueba($pruebas, 'Extensión fileinfo (revisa evidencias)', extension_loaded('fileinfo'));


// 2. Conexión
$pdo = null;

try {
    $pdo = Database::conexion();
    prueba($pruebas, 'Conexión a la base', true, "{$db['usuario']} → {$db['base']} en {$db['host']}:{$db['puerto']}");
} catch (PDOException $e) {
    prueba($pruebas, 'Conexión a la base', false, $e->getMessage());
}


// 3. Contenido de la base
if ($pdo) {

    $info = $pdo->query('SELECT VERSION() AS version, CURRENT_USER() AS usuario, NOW() AS ahora')->fetch();

    prueba($pruebas, 'Servidor', true, $info['version']);
    prueba($pruebas, 'Usuario conectado', true, $info['usuario']);
    prueba($pruebas, 'Hora de la base (Honduras)', true, $info['ahora'] . '  ·  PHP: ' . date('Y-m-d H:i:s'));

    $existentes = $pdo->query(
        'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach (['categorias', 'tipos_denuncia', 'contador_codigos', 'denuncias', 'evidencias', 'vista_denuncias'] as $tabla) {

        if (!in_array($tabla, $existentes, true)) {
            prueba($pruebas, "Tabla {$tabla}", false, 'No existe: vuelve a importar database/schema.sql');
            continue;
        }

        $total = (int) $pdo->query("SELECT COUNT(*) FROM `{$tabla}`")->fetchColumn();

        $ok = !in_array($tabla, ['categorias', 'tipos_denuncia'], true) || $total > 0;

        prueba($pruebas, "Tabla {$tabla}", $ok, "{$total} registro(s)" . ($ok ? '' : ': faltan los datos iniciales'));
    }

    // Permisos: debe poder leer y escribir, pero no debería poder borrar tablas
    $permisos = implode(' | ', $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN));
    $permisos = preg_replace("/IDENTIFIED BY PASSWORD '[^']*'/i", '', $permisos) ?? ''; // No mostrar el hash
    $tieneEscritura = stripos($permisos, 'INSERT') !== false || stripos($permisos, 'ALL PRIVILEGES') !== false;

    prueba($pruebas, 'Permisos del usuario', $tieneEscritura, $permisos);
}


// 4. Carpetas privadas
foreach (['temporal', 'evidencias'] as $carpeta) {

    $ruta = $config['rutas'][$carpeta];

    if (!is_dir($ruta)) {
        @mkdir($ruta, 0750, true);
    }

    prueba($pruebas, "Carpeta storage/{$carpeta} con permiso de escritura", is_dir($ruta) && is_writable($ruta));
}


$todoBien = !in_array(false, array_column($pruebas, 'ok'), true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Prueba de conexión | Canal de Denuncias</title>
    <style>
        body { font-family: Arial, sans-serif; background: #F4F8FA; color: #393939; margin: 0; padding: 24px; }
        main { max-width: 860px; margin: 0 auto; background: #fff; border: 1px solid #D6E3E8; border-radius: 12px; padding: 24px; }
        h1 { color: #00779D; font-size: 22px; margin-top: 0; }
        .resumen { padding: 12px 16px; border-radius: 8px; font-weight: bold; margin-bottom: 16px; }
        .bien { background: #E6F4EA; color: #1E7B34; }
        .mal { background: #FDECEA; color: #B3261E; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        td { padding: 8px; border-bottom: 1px solid #E5ECEF; vertical-align: top; }
        td:first-child { width: 28px; font-size: 16px; }
        td:nth-child(2) { font-weight: bold; width: 38%; }
        td:last-child { color: #59636D; word-break: break-word; }
        .nota { font-size: 13px; color: #59636D; margin-top: 16px; }
    </style>
</head>
<body>
<main>

    <h1>Prueba de conexión</h1>

    <div class="resumen <?= $todoBien ? 'bien' : 'mal' ?>">
        <?= $todoBien ? '✔ Todo está listo.' : '✘ Hay puntos por corregir (marcados con ✘).' ?>
    </div>

    <table>
        <?php foreach ($pruebas as $p): ?>
            <tr>
                <td><?= $p['ok'] ? '✔' : '✘' ?></td>
                <td><?= h($p['nombre']) ?></td>
                <td><?= h($p['detalle']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p class="nota">
        Página temporal de desarrollo. Para eliminarla, borra el archivo
        <code>public/prueba-conexion.php</code>.
    </p>

</main>
</body>
</html>
