<?php

/*
 * ========================================
 * CONFIGURACIÓN GENERAL DE LA APLICACIÓN
 * ========================================
 * Valores provisionales mientras PBS aprueba los definitivos.
 */

return [

    // Zona horaria de Honduras (para validar la fecha del incidente)
    'zona_horaria' => 'America/Tegucigalpa',

    // true durante el desarrollo local: muestra errores de PHP en pantalla
    'modo_desarrollo' => true,

    // Canales para consultar el estado de una denuncia con su código
    'contacto' => [
        'correo'           => 'reportesydenunciashn@pbs.group',
        'whatsapp'         => '+504 3276-1346',  // Como se muestra en pantalla
        'whatsapp_enlace'  => '50432761346',     // Solo dígitos, para wa.me
    ],

    // Nombre de la cookie de sesión
    'nombre_sesion' => 'PBS_DENUNCIAS',

    // Panel de administración (public/admin.php)
    'panel' => [
        'nombre_sesion'       => 'PBS_PANEL', // Cookie distinta a la del formulario
        'minutos_inactividad' => 15,          // Cierra la sesión si no se usa
        'intentos_maximos'    => 5,           // Intentos fallidos antes de bloquear
        'minutos_bloqueo'     => 15,          // Duración del bloqueo
        'contrasena_minima'   => 10,          // Caracteres mínimos de la contraseña
        'por_pagina'          => 20,          // Denuncias por página en el listado
    ],

    // Evidencias
    'adjuntos' => [
        'cantidad_maxima' => 5,
        'tamano_maximo'   => 10 * 1024 * 1024, // 10 MB por archivo

        // extensión => tipos MIME aceptados al revisar el contenido real
        'permitidos' => [
            'pdf'  => ['application/pdf'],
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png'  => ['image/png'],
            'doc'  => ['application/msword', 'application/x-ole-storage', 'application/CDFV2'],
            'docx' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
            ],
        ],
    ],

    // Carpetas privadas (fuera de public/)
    'rutas' => [
        'temporal'   => __DIR__ . '/../storage/temporal',
        'evidencias' => __DIR__ . '/../storage/evidencias',
    ],

    // Horas que se conservan una denuncia sin enviar y sus evidencias temporales
    'horas_temporales' => 1,

    // Límites de los campos de texto
    'limites' => [
        'nombre'      => 100,
        'apellidos'   => 100,
        'correo'      => 150,
        'telefono'    => 25,
        'lugar'       => 200,
        'persona'     => 200,
        'descripcion' => 5000,
    ],

];
