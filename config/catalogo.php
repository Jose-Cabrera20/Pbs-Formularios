<?php

/*
 * ========================================
 * CATEGORÍAS Y TIPOS DE DENUNCIA
 * ========================================
 * Lista provisional, pendiente de aprobación de PBS.
 * Es la única fuente: el formulario y el JavaScript la leen de aquí.
 * En la Fase 4 se pasará a las tablas categorias y tipos_denuncia.
 */

return [

    'etica' => [
        'nombre' => 'Ética y conducta',
        'tipos'  => [
            'Conducta inapropiada',
            'Conflicto de intereses',
            'Incumplimiento del código de ética',
        ],
    ],

    'laboral' => [
        'nombre' => 'Conducta laboral',
        'tipos'  => [
            'Acoso laboral',
            'Discriminación',
            'Maltrato',
            'Acoso sexual',
        ],
    ],

    'fraude' => [
        'nombre' => 'Fraude y corrupción',
        'tipos'  => [
            'Fraude',
            'Soborno',
            'Corrupción',
            'Uso indebido de recursos',
        ],
    ],

    'seguridad' => [
        'nombre' => 'Seguridad',
        'tipos'  => [
            'Seguridad física',
            'Seguridad de la información',
            'Riesgos laborales',
        ],
    ],

    'cumplimiento' => [
        'nombre' => 'Cumplimiento normativo',
        'tipos'  => [
            'Incumplimiento de políticas',
            'Incumplimiento legal',
            'Incumplimiento de procedimientos',
        ],
    ],

    'otros' => [
        'nombre' => 'Otros',
        'tipos'  => [
            'Otro tipo de incidente',
        ],
    ],

];
