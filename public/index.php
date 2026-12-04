<?php

/*
 * ========================================
 * PUNTO DE ENTRADA
 * ========================================
 * Todas las páginas pasan por aquí:
 *   index.php                        → formulario
 *   index.php?accion=revisar  (POST) → valida y va a revisión
 *   index.php?accion=revision        → pantalla de revisión
 *   index.php?accion=enviar   (POST) → registra la denuncia
 *   index.php?accion=confirmacion    → código de seguimiento
 *   index.php?accion=finalizar       → limpia y vuelve al inicio
 */

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$controlador = new DenunciaController($config);

$accion = $_GET['accion'] ?? 'formulario';
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

try {

    switch ($accion) {

        case 'revisar':
            $esPost ? $controlador->revisar() : redirigir('formulario');
            break;

        case 'revision':
            $controlador->revision();
            break;

        case 'enviar':
            $esPost ? $controlador->enviar() : redirigir('revision');
            break;

        case 'confirmacion':
            $controlador->confirmacion();
            break;

        case 'finalizar':
            $controlador->finalizar();
            break;

        case 'formulario':
        case 'editar':
        default:
            $controlador->formulario();
            break;

    }

} catch (PDOException $error) {

    // No se pudo conectar o consultar la base de datos
    error_log('[Canal de denuncias] ' . $error->getMessage());

    http_response_code(503);

    vista('error', [
        'titulo'  => 'Servicio no disponible | Canal de Denuncias',
        'detalle' => $config['modo_desarrollo'] ? $error->getMessage() : null,
    ]);

}
