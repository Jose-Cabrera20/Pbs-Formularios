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

    // true: muestra en la confirmación la franja amarilla de "versión de desarrollo".
    // Apagada para las pruebas con usuarios. Recordatorio: hasta la Fase 5
    // las denuncias NO se guardan aunque la pantalla diga "enviada".
    'aviso_demo' => false,

    // Canales para consultar el estado de una denuncia con su código
    'contacto' => [
        'correo'           => 'reportesydenunciashn@pbs.group',
        'whatsapp'         => '+504 3276-1346',  // Como se muestra en pantalla
        'whatsapp_enlace'  => '50432761346',     // Solo dígitos, para wa.me
    ],

    // Nombre de la cookie de sesión
    'nombre_sesion' => 'PBS_DENUNCIAS',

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

    // Horas que se conservan las evidencias temporales sin enviar
    'horas_temporales' => 3,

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
