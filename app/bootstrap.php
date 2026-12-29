<?php

/*
 * ========================================
 * ARRANQUE DE LA APLICACIÓN
 * ========================================
 * Carga configuración, inicia la sesión segura y los archivos comunes.
 */

declare(strict_types=1);

$config = require __DIR__ . '/../config/app.php';

date_default_timezone_set($config['zona_horaria']);

// Errores visibles solo en desarrollo
if ($config['modo_desarrollo']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}


// ========================================
// SESIÓN
// ========================================

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', (string) ($config['horas_temporales'] * 3600)); // PHP usa 24 min: poco para escribir una denuncia

// El panel de administración (public/admin.php) usa su propia sesión,
// separada de la del formulario público
session_name(defined('PBS_PANEL') ? $config['panel']['nombre_sesion'] : $config['nombre_sesion']);

session_set_cookie_params([
    'lifetime' => 0,           // Se borra al cerrar el navegador
    'path'     => '/',
    'httponly' => true,        // JavaScript no puede leer la cookie
    'samesite' => 'Strict',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

session_start();

// Las páginas tienen datos personales: el navegador no debe guardarlas
// en caché (así el botón "Atrás" no muestra una denuncia ya enviada).
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');


// ========================================
// ARCHIVOS COMUNES
// ========================================

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/models/Denuncia.php';
require_once __DIR__ . '/controllers/DenunciaController.php';
