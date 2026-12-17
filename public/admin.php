<?php

/*
 * ========================================
 * PANEL DE ADMINISTRACIÓN (PUNTO DE ENTRADA)
 * ========================================
 * Pantallas privadas para revisar las denuncias guardadas:
 *   admin.php                          → listado (requiere sesión)
 *   admin.php?accion=entrar            → inicio de sesión
 *   admin.php?accion=configurar        → crear el primer administrador
 *                                        (solo si no existe ninguno y
 *                                        solo desde esta computadora)
 *   admin.php?accion=ver&id=N          → detalle de una denuncia
 *   admin.php?accion=estado&id=N (POST)→ cambiar el estado de una denuncia
 *   admin.php?accion=evidencia&id=N    → ver o descargar un adjunto
 *   admin.php?accion=salir     (POST)  → cerrar sesión
 *
 * Usa una sesión distinta a la del formulario público.
 */

declare(strict_types=1);

// Indica a bootstrap.php que use la sesión del panel
define('PBS_PANEL', true);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/models/Administrador.php';
require_once __DIR__ . '/../app/models/ConsultaDenuncias.php';
require_once __DIR__ . '/../app/models/GestionDenuncias.php';
require_once __DIR__ . '/../app/controllers/AdminController.php';

// El panel no se puede mostrar dentro de otra página ni indexar en buscadores
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$controlador = new AdminController($config);

$accion = $_GET['accion'] ?? 'listado';
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

try {

    switch ($accion) {

        case 'entrar':
            $esPost ? $controlador->entrarPost() : $controlador->entrar();
            break;

        case 'configurar':
            $esPost ? $controlador->configurarPost() : $controlador->configurar();
            break;

        case 'ver':
            $controlador->ver();
            break;

        case 'estado':
            $esPost ? $controlador->cambiarEstado() : $controlador->ver();
            break;

        case 'evidencia':
            $controlador->evidencia();
            break;

        case 'salir':
            $esPost ? $controlador->salir() : $controlador->listado();
            break;

        case 'listado':
        default:
            $controlador->listado();
            break;

    }

} catch (PDOException $error) {

    error_log('[Panel de denuncias] ' . $error->getMessage());

    http_response_code(503);

    $controlador->errorServicio($config['modo_desarrollo'] ? $error->getMessage() : null);

}
